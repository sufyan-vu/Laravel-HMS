
<style>
    .maintenance-page {
        color: #263445;
        max-width: 1400px;
        margin: 0 auto;
    }

    .maintenance-page .page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    .maintenance-page .page-heading h2 {
        margin: 0;
        font-size: 21px;
        font-weight: 600;
    }

    .maintenance-page .page-heading p {
        margin: 5px 0 0;
        color: #718096;
        font-size: 13px;
    }

    .maintenance-page .panel {
        background: #fff;
        border: 1px solid #e0e5eb;
        border-radius: 6px;
        margin-bottom: 20px;
    }

    .maintenance-page .panel-header {
        padding: 15px 18px;
        border-bottom: 1px solid #e8edf1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .maintenance-page .panel-header h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
    }

    .maintenance-page .panel-body {
        padding: 18px;
    }

    .maintenance-page .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .maintenance-page .stat-card {
        background: #fff;
        border: 1px solid #e0e5eb;
        border-radius: 6px;
        padding: 17px;
    }

    .maintenance-page .stat-card .stat-label {
        color: #718096;
        font-size: 12px;
        margin-bottom: 9px;
    }

    .maintenance-page .stat-card .stat-value {
        font-size: 25px;
        line-height: 1.2;
        font-weight: 650;
        color: #263d56;
    }

    .maintenance-page .stat-card a {
        color: inherit;
        text-decoration: none;
    }

    .maintenance-page .table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .maintenance-page table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .maintenance-page th,
    .maintenance-page td {
        padding: 12px 14px;
        border-bottom: 1px solid #edf0f3;
        text-align: left;
        vertical-align: middle;
    }

    .maintenance-page th {
        background: #f7f9fb;
        color: #526273;
        font-weight: 600;
        white-space: nowrap;
    }

    .maintenance-page tbody tr:last-child td {
        border-bottom: none;
    }

    .maintenance-page tbody tr:hover {
        background: #fafbfd;
    }

    .maintenance-page .reference {
        font-weight: 650;
        color: #294966;
        text-decoration: none;
    }

    .maintenance-page .reference:hover {
        text-decoration: underline;
    }

    .maintenance-page .status {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 3px;
        border: 1px solid #d5dce3;
        background: #f5f7f9;
        color: #425466;
        font-size: 10px;
        font-weight: 650;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .maintenance-page .status-submitted {
        background: #fff8e8;
        border-color: #ead9a8;
        color: #80651c;
    }

    .maintenance-page .status-assigned,
    .maintenance-page .status-acknowledged {
        background: #eef5fb;
        border-color: #cbddec;
        color: #315d82;
    }

    .maintenance-page .status-in_progress {
        background: #edf4ff;
        border-color: #cbdcf5;
        color: #315d91;
    }

    .maintenance-page .status-awaiting_verification {
        background: #f5f0ff;
        border-color: #ded1f3;
        color: #674b91;
    }

    .maintenance-page .status-verified,
    .maintenance-page .status-closed {
        background: #edf7f0;
        border-color: #cce3d2;
        color: #356849;
    }

    .maintenance-page .status-rejected,
    .maintenance-page .status-cancelled {
        background: #fff0f0;
        border-color: #edcccc;
        color: #934646;
    }

    .maintenance-page .priority {
        font-weight: 650;
        font-size: 12px;
    }

    .maintenance-page .priority-urgent {
        color: #b42318;
    }

    .maintenance-page .priority-high {
        color: #b15b16;
    }

    .maintenance-page .priority-normal {
        color: #526273;
    }

    .maintenance-page .priority-low {
        color: #64748b;
    }

    .maintenance-page .btn {
        display: inline-block;
        padding: 8px 13px;
        border: 1px solid #cbd4dd;
        border-radius: 4px;
        background: #fff;
        color: #34495e;
        text-decoration: none;
        font-size: 12px;
        cursor: pointer;
    }

    .maintenance-page .btn-primary {
        background: #294966;
        border-color: #294966;
        color: #fff;
    }

    .maintenance-page .btn:hover {
        opacity: .9;
    }

    .maintenance-page .filters {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 12px;
    }

    .maintenance-page .filter-field {
        flex: 1;
        min-width: 160px;
    }

    .maintenance-page .filter-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #526273;
        margin-bottom: 6px;
    }

    .maintenance-page input,
    .maintenance-page select {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #cfd7df;
        border-radius: 4px;
        padding: 9px 10px;
        background: #fff;
        color: #263445;
        font-size: 13px;
    }

    .maintenance-page .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .maintenance-page .detail-item {
        border-bottom: 1px solid #edf0f3;
        padding: 9px 0;
    }

    .maintenance-page .detail-label {
        display: block;
        color: #718096;
        font-size: 11px;
        margin-bottom: 5px;
    }

    .maintenance-page .detail-value {
        font-size: 13px;
        font-weight: 550;
        overflow-wrap: anywhere;
    }

    .maintenance-page .description {
        white-space: pre-wrap;
        line-height: 1.7;
        font-size: 13px;
    }

    .maintenance-page .photo-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 13px;
    }

    .maintenance-page .photo-card {
        border: 1px solid #e0e5eb;
        border-radius: 5px;
        padding: 7px;
        min-width: 0;
    }

    .maintenance-page .photo-card img {
        width: 100%;
        height: 170px;
        object-fit: contain;
        background: #f5f7f9;
        display: block;
    }

    .maintenance-page .photo-card p {
        margin: 7px 0 2px;
        font-size: 11px;
        color: #64748b;
        overflow-wrap: anywhere;
    }

    .maintenance-page .timeline {
        border-left: 2px solid #dce3e9;
        margin-left: 7px;
        padding-left: 20px;
    }

    .maintenance-page .timeline-item {
        position: relative;
        padding-bottom: 20px;
    }

    .maintenance-page .timeline-item::before {
        content: "";
        position: absolute;
        left: -27px;
        top: 4px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #54738f;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #54738f;
    }

    .maintenance-page .timeline-title {
        font-size: 13px;
        font-weight: 650;
        margin-bottom: 4px;
    }

    .maintenance-page .timeline-meta {
        color: #718096;
        font-size: 11px;
        margin-bottom: 7px;
    }

    .maintenance-page .timeline-text {
        font-size: 12px;
        line-height: 1.6;
        white-space: pre-wrap;
    }

    .maintenance-page .empty-state {
        text-align: center;
        color: #718096;
        padding: 30px 15px;
        font-size: 13px;
    }

    .maintenance-page .pagination {
        padding: 15px;
    }

    @media (max-width: 900px) {
        .maintenance-page .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .maintenance-page .photo-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .maintenance-page .stats-grid,
        .maintenance-page .detail-grid,
        .maintenance-page .photo-grid {
            grid-template-columns: 1fr;
        }

        .maintenance-page .panel-body {
            padding: 13px;
        }
    }
</style>
