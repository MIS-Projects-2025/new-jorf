import React, { useEffect, useMemo, useState } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";

const quickFilters = [
    ["today", "Today"],
    ["this_week", "This week"],
    ["this_month", "This month"],
    ["last_30_days", "Last 30 days"],
    ["all_time", "All time"],
];
const tabs = ["Overview", "Logs", "Users"];
const css = `
*{box-sizing:border-box}.jorf-reports{min-height:100vh;background:#fff;color:#172033;padding:27px max(24px,6.2vw) 34px;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}.jl-container{max-width:1450px;margin:auto}.jl-header{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:23px}.jl-heading h1{font-size:22px;line-height:1.15;letter-spacing:-.4px;margin:0 0 4px;font-weight:750}.jl-heading p{font-size:14px;color:#758196;margin:0}.jl-buttons{display:flex;gap:9px}.jl-btn{white-space:nowrap;border:1px solid #d8dde5;border-radius:6px;background:white;color:#293448;font-size:13px;padding:9px 13px;cursor:pointer}.jl-btn.dark{background:#f97316;color:white;border-color:#f97316}.jl-filterbox{border:1px solid #e1e5eb;border-radius:9px;padding:17px 18px;display:flex;align-items:flex-end;gap:14px;overflow:visible;flex-wrap:wrap;margin-bottom:22px}.jl-user-picker{position:relative;min-width:150px}.jl-user-picker input{height:38px;width:100%;border:1px solid #d6dce5;background:white;border-radius:5px;padding:0 10px;color:#263247;font-size:12px;outline-color:#fcae6b}.jl-user-options{position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:20;background:#fff;border:1px solid #dce2eb;border-radius:6px;box-shadow:0 8px 24px #15234220;max-height:250px;overflow:auto;padding:4px}.jl-user-options button{display:block;width:100%;text-align:left;background:white;border:0;border-radius:4px;padding:8px;font-size:11px;color:#344157;cursor:pointer}.jl-user-options button:hover{background:#fff4ec}.jl-user-options .jl-user-all{color:#53637d;border-bottom:1px solid #edf0f5;border-radius:0}.jl-presets{display:flex;align-items:center;gap:5px;padding-bottom:0;flex:none}.jl-preset{background:#fff;border:1px solid #d7dce3;border-radius:5px;padding:9px 11px;font-size:12px;color:#354155;white-space:nowrap;cursor:pointer}.jl-preset.active{color:#fff;background:#f97316;border-color:#f97316}.jl-control{display:flex;flex-direction:column;gap:5px;font-size:11px;color:#606d81;flex:none}.jl-control input,.jl-control select{height:38px;min-width:112px;border:1px solid #d6dce5;background:white;border-radius:5px;padding:0 10px;color:#263247;font-size:12px;outline-color:#fcae6b}.jl-control select{min-width:84px}.jl-control.wide select{min-width:90px}.jl-range{display:flex;gap:15px}.jl-error{border:1px solid #f3cccc;background:#fff4f4;color:#a93737;border-radius:5px;padding:13px 14px;margin:0 0 20px;font-size:13px;overflow-wrap:anywhere}.jl-tabs{display:flex;gap:0;border-bottom:1px solid #e4e7ec;margin:0 0 22px}.jl-tab{background:transparent;border:0;border-bottom:2px solid transparent;padding:10px 14px 11px;color:#737e8e;font-size:13px;cursor:pointer;margin-bottom:-1px}.jl-tab:first-child{padding-left:13px}.jl-tab.active{color:#ea640c;border-color:#f97316;font-weight:650}.jl-explain{color:#98a1af;font-size:12px;margin:0 0 18px}.jl-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin:16px 0}.jl-card{border:1px solid #e4e8ed;border-radius:8px;padding:16px;background:#fff}.jl-kpi-title{font-size:12px;color:#69768b}.jl-kpi-value{font-size:24px;font-weight:750;margin-top:8px;color:#1b2639}.jl-kpi-sub{font-size:10px;color:#929baa;margin-top:4px}.jl-columns{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(270px,.8fr);gap:14px}.jl-card h2{font-size:14px;margin:0 0 4px}.jl-card .sub{font-size:11px;color:#8b95a4;margin:0}.jl-chart{height:185px;display:flex;align-items:stretch;gap:13px;margin:18px 4px 5px;border-bottom:1px solid #eceff2;overflow:auto}.jl-bar-group{min-width:33px;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px}.jl-bar-number{font-size:9px;color:#79869a}.jl-bar{width:24px;max-width:75%;background:#f97316;border-radius:4px 4px 0 0;min-height:3px}.jl-bar-label{height:18px;font-size:9px;color:#808b9a;white-space:nowrap}.jl-rank{display:flex;align-items:center;gap:10px;border-bottom:1px solid #f0f1f4;padding:11px 0}.jl-rank:last-child{border-bottom:0}.jl-avatar{width:29px;height:29px;border-radius:50%;background:#fff1e6;color:#c2570a;display:grid;place-items:center;font-size:9px;font-weight:700;flex:none}.jl-rank-name{flex:1;font-size:12px;color:#37445a}.jl-count{font-size:11px;color:#667286}.jl-table-wrap{overflow:auto;border:1px solid #e5e8ed;border-radius:7px}.jl-table{width:100%;border-collapse:collapse;white-space:nowrap;text-align:left}.jl-table th{background:#f8f9fb;color:#778397;font-size:9px;letter-spacing:.45px;text-transform:uppercase;padding:11px 12px;border-bottom:1px solid #e9edf2}.jl-table td{font-size:11px;color:#414e62;padding:12px;border-bottom:1px solid #edf0f3;vertical-align:top}.jl-table tr:last-child td{border-bottom:0}.jl-logid{color:#ea640c;font-weight:700}.jl-cell-sub{display:block;color:#939cab;font-size:10px;margin-top:4px;max-width:240px;overflow:hidden;text-overflow:ellipsis}.jl-chip{display:inline-block;padding:4px 7px;border-radius:12px;background:#f1f3f6;color:#59667a;font-size:9px;margin:1px 3px 1px 0}.jl-action{display:inline-block;padding:4px 8px;border-radius:12px;font-size:9px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;background:#f1f3f6;color:#59667a}.jl-action.created{background:#e5f7ee;color:#168256}.jl-action.updated{background:#fdeee0;color:#c2570a}.jl-action.deleted{background:#fdeaea;color:#b23434}.jl-changes{white-space:normal;max-width:330px;font-size:10px;color:#4c596e;line-height:1.65}.jl-changes strong{color:#28344a}.jl-changes .arrow{color:#9aa4b4;padding:0 3px}.jl-empty{padding:28px;text-align:center;color:#929baa;font-size:12px}.jl-smallstats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:14px}.jl-smallstat{padding:15px;border:1px solid #e8ebf0;border-radius:7px}.jl-smallstat strong{display:block;font-size:20px;margin-top:6px}.jl-note{font-size:10px;color:#97a0ad;margin-top:14px}.jl-loading{opacity:.65}
@media(max-width:950px){.jorf-reports{padding:22px 16px}.jl-filterbox{align-items:flex-start;flex-wrap:wrap}.jl-columns{grid-template-columns:1fr}.jl-header{align-items:flex-start;flex-direction:column}.jl-kpis{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){.jl-range{flex-wrap:wrap}.jl-tabs{overflow:auto}.jl-tab{white-space:nowrap;padding-left:10px;padding-right:10px}.jl-buttons{width:100%}.jl-btn{flex:1;font-size:11px;padding:9px 7px}.jl-kpis{gap:8px}.jl-card{padding:12px}}
`;

function dateInput(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}
function getDefaultRange(period) {
    const today = new Date();
    const end = new Date(today);
    end.setHours(23, 59, 59, 999);
    const start = new Date(today);
    start.setHours(0, 0, 0, 0);
    if (period === "last_30_days") start.setDate(start.getDate() - 29);
    if (period === "this_month") start.setDate(1);
    if (period === "this_week")
        start.setDate(start.getDate() - ((start.getDay() + 6) % 7));
    return [dateInput(start), dateInput(end)];
}
function humanDate(value) {
    if (!value) return "—";
    const d = new Date(`${value}T00:00:00`);
    return Number.isNaN(+d)
        ? value
        : new Intl.DateTimeFormat("en-US", {
              month: "2-digit",
              day: "2-digit",
              year: "numeric",
          }).format(d);
}
function dateTime(value) {
    if (!value) return "—";
    const d = new Date(String(value).replace(" ", "T"));
    return Number.isNaN(+d)
        ? value
        : new Intl.DateTimeFormat("en-PH", {
              month: "short",
              day: "numeric",
              year: "numeric",
              hour: "numeric",
              minute: "2-digit",
          }).format(d);
}
function actionClass(actionType) {
    const value = String(actionType || "").toLowerCase();
    if (value.startsWith("create")) return "created";
    if (value.startsWith("update")) return "updated";
    if (value.startsWith("delete")) return "deleted";
    return "";
}
function userInitials(name) {
    return String(name || "User")
        .split(/[\s._-]+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();
}

export default function JorfLogReport({
    initialReport = null,
    reportDataUrl = "/api/reports/jorf-logs",
    reportExportUrl = "/api/reports/jorf-logs/export",
}) {
    const [period, setPeriod] = useState("last_30_days");
    const initialRange = getDefaultRange("last_30_days");
    const [from, setFrom] = useState(initialRange[0]);
    const [to, setTo] = useState(initialRange[1]);
    const [groupBy, setGroupBy] = useState("day");
    const [module, setModule] = useState("");
    const [action, setAction] = useState("");
    const [actionBy, setActionBy] = useState("");
    const [department, setDepartment] = useState("");
    const [requestType, setRequestType] = useState("");
    const [keyword, setKeyword] = useState("");
    const [tab, setTab] = useState("Overview");
    const [report, setReport] = useState(initialReport);
    const [loading, setLoading] = useState(!initialReport);
    const [error, setError] = useState("");

    const query = useMemo(() => {
        const params = new URLSearchParams({ period, group_by: groupBy });
        if (period === "custom") {
            if (from) params.set("from", from);
            if (to) params.set("to", to);
        }
        if (module) params.set("module", module);
        if (action) params.set("action", action);
        if (actionBy) params.set("action_by", actionBy);
        if (department) params.set("department", department);
        if (requestType) params.set("request_type", requestType);
        if (keyword) params.set("keyword", keyword);
        return params.toString();
    }, [
        period,
        from,
        to,
        groupBy,
        module,
        action,
        actionBy,
        department,
        requestType,
        keyword,
    ]);

    useEffect(() => {
        if (initialReport) {
            setReport(initialReport);
            setLoading(false);
            return undefined;
        }
        if (period === "custom" && (!from || !to)) return undefined;
        const abort = new AbortController();
        setLoading(true);
        setError("");
        fetch(
            `${reportDataUrl}${reportDataUrl.includes("?") ? "&" : "?"}${query}`,
            {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
                signal: abort.signal,
            },
        )
            .then(async (response) => {
                const text = await response.text();
                let json;
                try {
                    json = JSON.parse(text);
                } catch {
                    const excerpt =
                        text
                            .replace(/<[^>]*>/g, " ")
                            .trim()
                            .slice(0, 90) || "(empty response)";
                    throw new Error(
                        `HTTP ${response.status}. Expected JSON but received a non-JSON response: ${excerpt}`,
                    );
                }
                if (!response.ok)
                    throw new Error(
                        json.message ||
                            `HTTP ${response.status}. Unable to load the report.`,
                    );
                if (!json?.data)
                    throw new Error(
                        'Invalid report response. Expected a "data" object.',
                    );
                return json.data;
            })
            .then(setReport)
            .catch((reason) => {
                if (reason.name !== "AbortError") setError(reason.message);
            })
            .finally(() => {
                if (!abort.signal.aborted) setLoading(false);
            });
        return () => abort.abort();
    }, [query, initialReport, period, from, to, reportDataUrl]);

    const options = report?.options || {};
    const logs = report?.logs || [];
    const users = report?.users || [];
    const summary = report?.summary || {};
    const chart = report?.chart || [];
    const max = Math.max(1, ...chart.map((row) => row.count));
    const range =
        period === "all_time"
            ? "All available dates"
            : `${humanDate(from)} to ${humanDate(to)}`;
    const withQuery = (url) => `${url}${url.includes("?") ? "&" : "?"}${query}`;
    const presetClick = (value) => {
        setPeriod(value);
        if (value !== "all_time") {
            const dates = getDefaultRange(value);
            setFrom(dates[0]);
            setTo(dates[1]);
        }
    };

    return (
        <AuthenticatedLayout>
            <main className={`jorf-reports ${loading ? "jl-loading" : ""}`}>
                <style>{css}</style>
                <div className="jl-container">
                    <header className="jl-header">
                        <div className="jl-heading">
                            <h1>JORF logs</h1>
                            <p>Audit trail ng JORF records • {range}</p>
                        </div>
                        <div className="jl-buttons">
                            <button
                                className="jl-btn dark"
                                onClick={() =>
                                    window.location.assign(
                                        withQuery(reportExportUrl),
                                    )
                                }
                            >
                                Export logs (Excel)
                            </button>
                        </div>
                    </header>
                    <section className="jl-filterbox">
                        <div className="jl-presets">
                            {quickFilters.map(([value, label]) => (
                                <button
                                    key={value}
                                    className={`jl-preset ${period === value ? "active" : ""}`}
                                    onClick={() => presetClick(value)}
                                >
                                    {label}
                                </button>
                            ))}
                            <button
                                className={`jl-preset ${period === "custom" ? "active" : ""}`}
                                onClick={() => setPeriod("custom")}
                            >
                                Custom
                            </button>
                        </div>
                        <div className="jl-range">
                            <label className="jl-control">
                                From
                                <input
                                    type="date"
                                    value={from}
                                    onChange={(e) => {
                                        setFrom(e.target.value);
                                        setPeriod("custom");
                                    }}
                                />
                            </label>
                            <label className="jl-control">
                                To
                                <input
                                    type="date"
                                    value={to}
                                    onChange={(e) => {
                                        setTo(e.target.value);
                                        setPeriod("custom");
                                    }}
                                />
                            </label>
                        </div>
                        <label className="jl-control">
                            Group trend by
                            <select
                                value={groupBy}
                                onChange={(e) => setGroupBy(e.target.value)}
                            >
                                <option value="day">Day</option>
                                <option value="week">Week</option>
                                <option value="month">Month</option>
                            </select>
                        </label>
                        <label className="jl-control wide">
                            Module
                            <select
                                value={module}
                                onChange={(e) => setModule(e.target.value)}
                            >
                                <option value="">All</option>
                                {(options.modules || []).map((item) => (
                                    <option key={item.value} value={item.value}>
                                        {item.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="jl-control wide">
                            Action
                            <select
                                value={action}
                                onChange={(e) => setAction(e.target.value)}
                            >
                                <option value="">All</option>
                                {(options.actions || []).map((v) => (
                                    <option key={v}>{v}</option>
                                ))}
                            </select>
                        </label>
                        <label className="jl-control wide">
                            Department
                            <select
                                value={department}
                                onChange={(e) => setDepartment(e.target.value)}
                            >
                                <option value="">All</option>
                                {(options.departments || []).map((v) => (
                                    <option key={v}>{v}</option>
                                ))}
                            </select>
                        </label>
                        <label className="jl-control wide">
                            Request type
                            <select
                                value={requestType}
                                onChange={(e) => setRequestType(e.target.value)}
                            >
                                <option value="">All</option>
                                {(options.request_types || []).map((v) => (
                                    <option key={v}>{v}</option>
                                ))}
                            </select>
                        </label>
                        <label className="jl-control wide">
                            Action by
                            <UserPicker
                                users={options.users || []}
                                value={actionBy}
                                onChange={setActionBy}
                            />
                        </label>
                        <label className="jl-control">
                            Keyword
                            <input
                                type="text"
                                value={keyword}
                                placeholder="remarks / record id"
                                onChange={(e) => setKeyword(e.target.value)}
                            />
                        </label>
                    </section>
                    {error && (
                        <div className="jl-error" role="alert">
                            {error}
                        </div>
                    )}
                    <nav className="jl-tabs">
                        {tabs.map((name) => (
                            <button
                                key={name}
                                className={`jl-tab ${tab === name ? "active" : ""}`}
                                onClick={() => setTab(name)}
                            >
                                {name}
                            </button>
                        ))}
                    </nav>

                    {tab === "Overview" && (
                        <>
                            <p className="jl-explain">
                                Reports include logs recorded (action_at) during
                                the selected date range. The Excel export
                                follows the currently applied filters.
                            </p>
                            <section className="jl-kpis">
                                <article className="jl-card">
                                    <div className="jl-kpi-title">
                                        Total logs
                                    </div>
                                    <div className="jl-kpi-value">
                                        {summary.total_logs ?? 0}
                                    </div>
                                    <div className="jl-kpi-sub">
                                        Log entries in range
                                    </div>
                                </article>
                                <article className="jl-card">
                                    <div className="jl-kpi-title">Created</div>
                                    <div className="jl-kpi-value">
                                        {summary.created ?? 0}
                                    </div>
                                    <div className="jl-kpi-sub">
                                        CREATE actions recorded
                                    </div>
                                </article>
                                <article className="jl-card">
                                    <div className="jl-kpi-title">Updated</div>
                                    <div className="jl-kpi-value">
                                        {summary.updated ?? 0}
                                    </div>
                                    <div className="jl-kpi-sub">
                                        UPDATE actions recorded
                                    </div>
                                </article>
                                <article className="jl-card">
                                    <div className="jl-kpi-title">Deleted</div>
                                    <div className="jl-kpi-value">
                                        {summary.deleted ?? 0}
                                    </div>
                                    <div className="jl-kpi-sub">
                                        DELETE actions recorded
                                    </div>
                                </article>
                            </section>
                            <section className="jl-columns">
                                <article className="jl-card">
                                    <h2>Log activity</h2>
                                    <p className="sub">
                                        Logs recorded per{" "}
                                        {groupBy === "day"
                                            ? "day"
                                            : groupBy === "week"
                                              ? "week"
                                              : "month"}
                                    </p>
                                    {chart.length ? (
                                        <div className="jl-chart">
                                            {chart.map((row) => (
                                                <div
                                                    className="jl-bar-group"
                                                    key={row.label}
                                                    title={`${row.count} logs`}
                                                >
                                                    <span className="jl-bar-number">
                                                        {row.count}
                                                    </span>
                                                    <div
                                                        className="jl-bar"
                                                        style={{
                                                            height: `${Math.max(3, (row.count / max) * 100)}%`,
                                                        }}
                                                    />
                                                    <span className="jl-bar-label">
                                                        {row.label}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="jl-empty">
                                            No logs found for the selected date
                                            range.
                                        </div>
                                    )}
                                </article>
                                <article className="jl-card">
                                    <h2>Most active users</h2>
                                    <p className="sub">
                                        Log entries recorded per user
                                    </p>
                                    {users.slice(0, 6).map((user) => (
                                        <div className="jl-rank" key={user.id}>
                                            <span className="jl-avatar">
                                                {userInitials(user.name)}
                                            </span>
                                            <span className="jl-rank-name">
                                                {user.name}
                                            </span>
                                            <span className="jl-count">
                                                {user.log_count} logs
                                            </span>
                                        </div>
                                    ))}
                                    {!users.length && (
                                        <div className="jl-empty">
                                            No user activity found for this date
                                            range.
                                        </div>
                                    )}
                                </article>
                            </section>
                        </>
                    )}

                    {tab === "Logs" && (
                        <>
                            <p className="jl-explain">
                                Latest {logs.length} log(s) shown below — the
                                Excel export includes ALL matching rows.
                            </p>
                            <LogTable logs={logs} />
                        </>
                    )}
                    {tab === "Users" && (
                        <>
                            <p className="jl-explain">
                                Number of log entries recorded by each user
                                during the selected date range.
                            </p>
                            <RankTable
                                rows={users.map((u) => ({
                                    label: u.name,
                                    count: u.log_count,
                                }))}
                                heading="User"
                            />
                        </>
                    )}
                    <p className="jl-note">
                        Changes are computed by comparing old_values and
                        new_values; fields with identical values are hidden.
                    </p>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}

function UserPicker({ users, value, onChange }) {
    const [query, setQuery] = useState("");
    const [open, setOpen] = useState(false);
    const selected = users.find((user) => String(user.id) === String(value));
    const matches = users
        .filter((user) =>
            String(user.name).toLowerCase().includes(query.toLowerCase()),
        )
        .slice(0, 80);
    const choose = (user) => {
        onChange(user ? String(user.id) : "");
        setQuery(user ? user.name : "");
        setOpen(false);
    };
    return (
        <div className="jl-user-picker">
            <input
                type="text"
                value={query || (selected ? selected.name : "")}
                placeholder="All users"
                autoComplete="off"
                role="combobox"
                aria-expanded={open}
                onFocus={() => {
                    if (value) {
                        onChange("");
                        setQuery("");
                    }
                    setOpen(true);
                }}
                onChange={(event) => {
                    setQuery(event.target.value);
                    onChange("");
                    setOpen(true);
                }}
                onBlur={() => setTimeout(() => setOpen(false), 150)}
            />
            {open && (
                <div className="jl-user-options" role="listbox">
                    <button
                        type="button"
                        className="jl-user-all"
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={() => choose(null)}
                    >
                        All users
                    </button>
                    {matches.map((user) => (
                        <button
                            type="button"
                            key={user.id}
                            role="option"
                            onMouseDown={(event) => event.preventDefault()}
                            onClick={() => choose(user)}
                        >
                            {user.name}
                        </button>
                    ))}
                    {!matches.length && (
                        <div className="jl-empty">No matching users.</div>
                    )}
                </div>
            )}
        </div>
    );
}

function RankTable({ rows, heading }) {
    return (
        <div className="jl-table-wrap">
            <table className="jl-table">
                <thead>
                    <tr>
                        <th>{heading}</th>
                        <th>Log count</th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.label}>
                            <td>{row.label}</td>
                            <td>{row.count}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {!rows.length && (
                <div className="jl-empty">
                    No records found for the selected date range.
                </div>
            )}
        </div>
    );
}

function LogTable({ logs }) {
    return (
        <div className="jl-table-wrap">
            <table className="jl-table">
                <thead>
                    <tr>
                        <th>Log</th>
                        <th>JORF / Record</th>
                        <th>Requestor</th>
                        <th>Action</th>
                        <th>Action by</th>
                        <th>Action at</th>
                        <th>Changes</th>
                        <th>Remarks</th>
                        <th>Related</th>
                    </tr>
                </thead>
                <tbody>
                    {logs.map((log) => (
                        <tr key={log.id}>
                            <td>
                                <span className="jl-logid">#{log.id}</span>
                            </td>
                            <td>
                                {log.record_id}
                                <span className="jl-cell-sub">
                                    {log.module}
                                    {log.jorf?.status
                                        ? ` • ${log.jorf.status}`
                                        : ""}
                                </span>
                            </td>
                            <td>
                                {log.jorf ? (
                                    <>
                                        {log.jorf.empname}
                                        <span className="jl-cell-sub">
                                            {[
                                                log.jorf.department,
                                                log.jorf.request_type,
                                            ]
                                                .filter(Boolean)
                                                .join(" • ")}
                                        </span>
                                    </>
                                ) : (
                                    "—"
                                )}
                            </td>
                            <td>
                                <span
                                    className={`jl-action ${actionClass(log.action_type)}`}
                                >
                                    {log.action_type}
                                </span>
                            </td>
                            <td>{log.action_by}</td>
                            <td>{dateTime(log.action_at)}</td>
                            <td>
                                {log.changes?.length ? (
                                    <div className="jl-changes">
                                        {log.changes.map((change) => (
                                            <div key={change.field}>
                                                <strong>{change.field}</strong>:{" "}
                                                {change.old ?? "—"}
                                                <span className="arrow">→</span>
                                                {change.new ?? "—"}
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    "—"
                                )}
                            </td>
                            <td>
                                {log.remarks ? (
                                    <span className="jl-cell-sub">
                                        {log.remarks}
                                    </span>
                                ) : (
                                    "—"
                                )}
                            </td>
                            <td>
                                {log.related ? (
                                    <span className="jl-chip">
                                        {log.related}
                                    </span>
                                ) : (
                                    "—"
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {!logs.length && (
                <div className="jl-empty">
                    No logs found for the selected date range.
                </div>
            )}
        </div>
    );
}
