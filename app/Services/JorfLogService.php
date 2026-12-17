<?php

namespace App\Services;

use App\Models\JorfLog;
use App\Models\JorfTable;
use App\Models\Masterlist;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class JorfLogService
{
    /**
     * Buong report payload para sa JSON endpoint —
     * options, summary, chart, users, logs.
     */
    public function report(array $filters): array
    {
        $query = $this->buildQuery($filters);

        // I-resolve lahat ng EMPID -> EMPNAME sa isang query lang
        // (same pattern ng ticketing: Masterlist model via EMPID)
        $names = $this->empNames(
            JorfLog::query()->whereNotNull('action_by')->distinct()->pluck('action_by')->all()
        );
        $label = fn ($id) => $names[$id] ?? (string) $id;

        return [
            'options' => $this->options($label),
            'summary' => $this->summary(clone $query),
            'chart'   => $this->chart(clone $query, $filters['group_by'] ?? 'day'),
            'users'   => $this->users(clone $query, $label),
            'logs'    => $this->logs(clone $query, $label),
        ];
    }

    /**
     * SHARED query builder — ito rin ang ginagamit ng Excel export
     * para siguradong pareho lagi ang preview at yung na-download.
     * NOTE: yung action_by filter ay EMPID pa rin ang value.
     */
    public function buildQuery(array $filters): Builder
    {
        [$from, $to] = $this->resolveRange($filters);

        return JorfLog::query()
            ->when($from, fn ($q) => $q->where('action_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('action_at', '<=', $to))
            ->when($filters['module'] ?? null, fn ($q, $v) => $q->where('loggable_type', $v))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action_type', $v))
            ->when($filters['action_by'] ?? null, fn ($q, $v) => $q->where('action_by', $v))
            // NOTE: sadyang whereIn (values) imbes na whereHas (column = column)
            // dahil magkaiba ang collation ng jorf_logs at jorf_table
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->whereIn(
                'loggable_id',
                JorfTable::query()->where('department', $v)->pluck('jorf_id')->all()
            ))
            ->when($filters['request_type'] ?? null, fn ($q, $v) => $q->whereIn(
                'loggable_id',
                JorfTable::query()->where('request_type', $v)->pluck('jorf_id')->all()
            ))
            ->when($filters['keyword'] ?? null, function ($q, $v) {
                $jorfIds = JorfTable::query()
                    ->where(function ($j) use ($v) {
                        $j->where('empname', 'like', "%{$v}%")
                            ->orWhere('details', 'like', "%{$v}%");
                    })
                    ->pluck('jorf_id')
                    ->all();

                $q->where(function ($sub) use ($v, $jorfIds) {
                    $sub->where('remarks', 'like', "%{$v}%")
                        ->orWhere('loggable_id', 'like', "%{$v}%");

                    if (!empty($jorfIds)) {
                        $sub->orWhereIn('loggable_id', $jorfIds);
                    }
                });
            });
    }

    /**
     * EMPID => EMPNAME map galing sa Masterlist.
     * Fallback sa raw ID kung walang match.
     */
    public function empNames(array $empIds): array
    {
        if (empty($empIds)) {
            return [];
        }

        return Masterlist::query()
            ->whereIn('EMPID', $empIds)
            ->pluck('EMPNAME', 'EMPID')
            ->all();
    }

    /**
     * Name map para sa lahat ng distinct action_by ng isang filtered query
     * — ginagamit ng Excel export.
     */
    public function empNamesForQuery(Builder $query): array
    {
        return $this->empNames(
            (clone $query)->whereNotNull('action_by')->distinct()->pluck('action_by')->all()
        );
    }

    /**
     * Ginagawang readable diff ang old_values vs new_values.
     * Skip ang fields na walang pagbabago.
     *
     * @return array<int, array{field: string, old: string|null, new: string|null}>
     */
    public function diff(?array $old, ?array $new): array
    {
        $old = $old ?? [];
        $new = $new ?? [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));

        $changes = [];
        foreach ($keys as $key) {
            $before = $this->stringify($old[$key] ?? null);
            $after  = $this->stringify($new[$key] ?? null);

            if ($before === $after) {
                continue;
            }

            $changes[] = ['field' => $key, 'old' => $before, 'new' => $after];
        }

        return $changes;
    }

    public function stringify($value): ?string
    {
        if (is_null($value) || $value === '') {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    // ============================================================
    // Internals
    // ============================================================

    protected function resolveRange(array $filters): array
    {
        $period = $filters['period'] ?? 'last_30_days';

        if ($period === 'all_time') {
            return [null, null];
        }

        if ($period === 'custom') {
            return [
                !empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null,
                !empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null,
            ];
        }

        $now = now();

        return match ($period) {
            'today'      => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'this_week'  => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            default      => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()], // last_30_days
        };
    }

    protected function options(callable $label): array
    {
        return [
            'modules' => JorfLog::query()
                ->select('loggable_type')->distinct()->orderBy('loggable_type')
                ->pluck('loggable_type')
                ->map(fn ($type) => ['value' => $type, 'label' => class_basename($type)])
                ->values(),
            'actions' => JorfLog::query()
                ->select('action_type')->distinct()->orderBy('action_type')
                ->pluck('action_type'),
            'users' => JorfLog::query()
                ->select('action_by')->distinct()->whereNotNull('action_by')
                ->pluck('action_by')
                ->map(fn ($id) => ['id' => (string) $id, 'name' => $label($id)])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'departments' => JorfTable::query()
                ->select('department')->distinct()->whereNotNull('department')
                ->orderBy('department')->pluck('department'),
            'request_types' => JorfTable::query()
                ->select('request_type')->distinct()->whereNotNull('request_type')
                ->orderBy('request_type')->pluck('request_type'),
        ];
    }

    protected function summary(Builder $query): array
    {
        $byAction = (clone $query)
            ->select('action_type', DB::raw('COUNT(*) as total'))
            ->groupBy('action_type')
            ->pluck('total', 'action_type');

        $countLike = function (string $needle) use ($byAction) {
            return $byAction
                ->filter(fn ($total, $action) => str_starts_with(strtolower($action), $needle))
                ->sum();
        };

        return [
            'total_logs' => $byAction->sum(),
            'created'    => $countLike('create'),
            'updated'    => $countLike('update'),
            'deleted'    => $countLike('delete'),
        ];
    }

    protected function chart(Builder $query, string $groupBy): array
    {
        [$expression, $format] = match ($groupBy) {
            'week'  => ["YEARWEEK(action_at, 3)", fn ($v) => 'Wk ' . substr((string) $v, 4)],
            'month' => ["DATE_FORMAT(action_at, '%Y-%m')", fn ($v) => Carbon::parse($v . '-01')->format('M Y')],
            default => ["DATE(action_at)", fn ($v) => Carbon::parse($v)->format('M j')],
        };

        return $query
            ->select(DB::raw("{$expression} as bucket"), DB::raw('COUNT(*) as total'))
            ->whereNotNull('action_at')
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->map(fn ($row) => ['label' => $format($row->bucket), 'count' => (int) $row->total])
            ->values()
            ->all();
    }

    protected function users(Builder $query, callable $label): array
    {
        return $query
            ->select('action_by', DB::raw('COUNT(*) as total'))
            ->whereNotNull('action_by')
            ->groupBy('action_by')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'id'        => (string) $row->action_by,
                'name'      => $label($row->action_by),
                'log_count' => (int) $row->total,
            ])
            ->values()
            ->all();
    }

    protected function logs(Builder $query, callable $label, int $limit = 500): array
    {
        return $query
            ->with('jorf')
            ->orderByDesc('action_at')
            ->limit($limit)
            ->get()
            ->map(fn (JorfLog $log) => [
                'id'          => $log->id,
                'module'      => class_basename($log->loggable_type),
                'record_id'   => $log->loggable_id,
                'jorf'        => $log->jorf ? [
                    'empname'      => $log->jorf->empname,
                    'department'   => $log->jorf->department,
                    'request_type' => $log->jorf->request_type,
                    'status'       => $log->jorf->status,
                ] : null,
                'action_type' => $log->action_type,
                'action_by'   => $log->action_by ? $label($log->action_by) : null,
                'action_at'   => optional($log->action_at)->toDateTimeString(),
                'changes'     => $this->diff($log->old_values, $log->new_values),
                'remarks'     => $log->remarks,
                'related'     => $log->related_type
                    ? class_basename($log->related_type) . ' #' . $log->related_id
                    : null,
            ])
            ->values()
            ->all();
    }
}
