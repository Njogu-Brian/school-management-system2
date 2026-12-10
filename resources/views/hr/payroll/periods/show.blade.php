@extends('layouts.app')

@push('styles')
    @include('settings.partials.styles')
    @include('hr.payroll.partials.styles')
    <style>
        /* Sticky records toolbar: search + totals stay visible while scrolling the staff list */
        .payroll-sticky-bar {
            position: sticky;
            top: 0;
            z-index: 4;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid var(--settings-border, #e5e7eb);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.05);
        }

        .payroll-sticky-bar .psb-totals {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .payroll-sticky-bar .psb-chip {
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            padding: 3px 10px;
            border: 1px solid #e5e7eb;
            border-radius: 999px;
            background: #f8fafc;
            font-size: 0.78rem;
            white-space: nowrap;
        }

        .payroll-sticky-bar .psb-chip > span {
            color: #64748b;
        }

        .payroll-sticky-bar .psb-chip > strong {
            color: #0f172a;
            font-weight: 700;
        }

        .payroll-sticky-bar .psb-chip-strong {
            background: #ecfdf5;
            border-color: #a7f3d0;
        }

        .payroll-sticky-bar .psb-chip-accent {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .payroll-sticky-bar .psb-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .payroll-sticky-bar .psb-search {
            position: relative;
            display: flex;
            align-items: center;
            margin: 0;
            width: min(240px, 100%);
        }

        .payroll-sticky-bar .psb-search i {
            position: absolute;
            left: 10px;
            color: #94a3b8;
            font-size: 0.85rem;
            pointer-events: none;
        }

        .payroll-sticky-bar .psb-search input {
            width: 100%;
            height: 34px;
            padding: 4px 12px 4px 30px;
            border: 1px solid #d1d5db;
            border-radius: 999px;
            background: #fff;
            font-size: 0.875rem;
        }

        .payroll-sticky-bar .psb-search input:focus {
            outline: none;
            border-color: #14b8a6;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.15);
        }

        .payroll-sticky-bar .psb-count {
            font-size: 0.8rem;
            color: #64748b;
            margin-left: auto;
        }

        .payroll-sticky-bar .psb-paid-btn {
            height: 34px;
            padding: 0 14px;
            border-radius: 999px;
            font-weight: 600;
            white-space: nowrap;
        }

        #payrollRecordRows .record-check {
            cursor: pointer;
        }

        @media (max-width: 575.98px) {
            .payroll-sticky-bar .psb-count {
                margin-left: 0;
            }

            .payroll-sticky-bar .psb-search {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
<div class="settings-page payroll-page">
    <div class="settings-shell">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="page-header">
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                <div class="flex-grow-1" style="min-width: min(100%, 16rem);">
                    <div class="crumb">HR & Payroll / Payroll Periods</div>
                    <h1 class="mb-1">Payroll Period: {{ $period->period_name }}</h1>
                    <p class="text-muted mb-0">View and manage payroll period.</p>
                </div>
                @php
                    $badgeColors = [
                        'draft' => 'pill-secondary',
                        'processing' => 'pill-warning',
                        'completed' => 'pill-success',
                        'locked' => 'pill-danger'
                    ];
                    $badge = $badgeColors[$period->status] ?? 'pill-secondary';
                @endphp
                <span class="pill-badge {{ $badge }}">{{ ucfirst($period->status) }}</span>
            </div>

            <div class="payroll-actions mt-3">
                <a href="{{ route('hr.payroll.periods.index') }}" class="btn btn-ghost-strong">
                    <i class="bi bi-arrow-left"></i> Back to Periods
                </a>

                @if($period->status === 'draft')
                    <form action="{{ route('hr.payroll.periods.process', $period->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Process payroll for this period? This will generate payroll records for all active staff.')">
                        @csrf
                        <button type="submit" class="btn btn-settings-primary">
                            <i class="bi bi-play-circle"></i> Process Payroll
                        </button>
                    </form>
                @endif

                @if($period->status === 'completed' && $period->payrollRecords->where('status', 'draft')->count() > 0)
                    <form action="{{ route('hr.payroll.periods.approve', $period->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve all draft payroll records for this period?')">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check2-circle"></i> Approve Drafts
                        </button>
                    </form>
                @endif

                @if(in_array($period->status, ['completed', 'processing']) && $period->payrollRecords->count() > 0)
                    <form action="{{ route('hr.payroll.periods.recalculate', $period->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Recalculate this period? Earnings, statutory deductions, advances, and custom deductions will be refreshed from the current setup. Manual bonuses and cancelled slips are kept. Paid slips are unchanged.')">
                        @csrf
                        <button type="submit" class="btn btn-ghost-strong">
                            <i class="bi bi-arrow-repeat"></i> Recalculate Period
                        </button>
                    </form>
                @endif

                @if(in_array($period->status, ['completed', 'locked']) && $period->payrollRecords->count() > 0)
                    <div class="btn-group">
                        <button type="button" class="btn btn-ghost-strong dropdown-toggle" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                            <i class="bi bi-download"></i> Exports
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item js-selected-export" href="#" data-export-url="{{ route('hr.payroll.periods.exports.imbank', $period->id) }}">
                                    IM Bank Salary Upload (XLS) - Selected staff
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.imbank', $period->id) }}">
                                    IM Bank Salary Upload (XLS) - All staff
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.nssf', $period->id) }}">
                                    NSSF Upload (XLSX)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.shif', $period->id) }}">
                                    SHIF Upload (XLSX)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.kra_paye_itax', $period->id) }}">
                                    KRA PAYE iTax ZIP
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.kra_paye', $period->id) }}">
                                    KRA PAYE (CSV)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item js-selected-export" href="#" data-export-url="{{ route('hr.payroll.periods.exports.mpesa', $period->id) }}">
                                    MPESA Payout List (CSV) - Selected staff
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('hr.payroll.periods.exports.mpesa', $period->id) }}">
                                    MPESA Payout List (CSV) - All staff
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                @if($period->status === 'completed')
                    <form action="{{ route('hr.payroll.periods.lock', $period->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Lock this payroll period?')">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-lock"></i> Lock
                        </button>
                    </form>
                @endif

                @if(in_array($period->status, ['completed', 'locked']) && !$period->payment_journal_entry_id)
                    <form action="{{ route('hr.payroll.periods.mark-paid', $period->id) }}" method="POST" class="payroll-pay-form" onsubmit="return confirm('Mark payroll as paid and post to the general ledger?')">
                        @csrf
                        <select name="bank_account_id" class="form-select">
                            <option value="">Pay from default bank GL</option>
                            @foreach($bankAccounts ?? [] as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-cash-stack"></i> Mark Paid &amp; Post GL
                        </button>
                    </form>
                @endif

                @if($period->payment_journal_entry_id)
                    <span class="pill-badge pill-success">Paid {{ optional($period->paid_at)->format('d M Y') }}</span>
                @endif
            </div>
        </div>

        @include('partials.alerts')

        <div class="row mb-3 g-3">
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card primary">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Total Staff</p>
                        <h3 class="mb-0">{{ $period->staff_count ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card success">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Total Gross</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_gross ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card danger">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Total Deductions</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_deductions ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card info">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Total Net</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_net ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-3 g-3">
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card secondary">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Employee Statutory</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_employee_statutory ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card warning">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Employer Statutory</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_employer_statutory ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card danger">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Loan Repayments</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_loan_repayments ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="settings-card stat-card success">
                    <div class="card-body">
                        <p class="mb-1 text-muted small">Total Amount Required</p>
                        <h3 class="mb-0">Ksh {{ number_format($period->total_amount_required ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="settings-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0">Period Information</h5>
                    <p class="text-muted small mb-0">Key dates and status for this run.</p>
                </div>
                <span class="pill-badge pill-secondary">Ref #{{ $period->id }}</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">Period Name</label>
                        <div class="fw-semibold">{{ $period->period_name }}</div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">Status</label>
                        <div><span class="pill-badge {{ $badge }}">{{ ucfirst($period->status) }}</span></div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">Start Date</label>
                        <div>{{ $period->start_date->format('F d, Y') }}</div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">End Date</label>
                        <div>{{ $period->end_date->format('F d, Y') }}</div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">Pay Date</label>
                        <div>{{ $period->pay_date->format('F d, Y') }}</div>
                    </div>
                    @if($period->processed_at)
                    <div class="col-sm-6 mb-3">
                        <label class="text-muted small">Processed At</label>
                        <div>{{ $period->processed_at->format('F d, Y H:i') }}</div>
                        @if($period->processedBy)
                            <div class="small text-muted">By: {{ $period->processedBy->name }}</div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>

        @if($period->payrollRecords->count() > 0)
        <div class="settings-card mt-3 payroll-records-card" id="payrollRecordsCard">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0">Payroll Records ({{ $period->payrollRecords->count() }})</h5>
                    <p class="text-muted small mb-0">Select staff to export or mark as paid in bulk</p>
                </div>
                <span class="pill-badge {{ $period->payrollRecords->where('status', 'draft')->count() > 0 ? 'pill-warning' : 'pill-info' }}">
                    {{ $period->payrollRecords->where('status', 'draft')->count() > 0 ? 'Review required' : 'Approved' }}
                </span>
            </div>

            <div class="payroll-sticky-bar">
                <div class="psb-totals">
                    <span class="psb-chip"><span>Staff</span><strong>{{ $period->staff_count ?? 0 }}</strong></span>
                    <span class="psb-chip"><span>Gross</span><strong>{{ number_format($period->total_gross ?? 0, 2) }}</strong></span>
                    <span class="psb-chip"><span>Deductions</span><strong>{{ number_format($period->total_deductions ?? 0, 2) }}</strong></span>
                    <span class="psb-chip"><span>Net</span><strong>{{ number_format($period->total_net ?? 0, 2) }}</strong></span>
                    <span class="psb-chip"><span>Employee statutory</span><strong>{{ number_format($period->total_employee_statutory ?? 0, 2) }}</strong></span>
                    <span class="psb-chip"><span>Employer statutory</span><strong>{{ number_format($period->total_employer_statutory ?? 0, 2) }}</strong></span>
                    <span class="psb-chip"><span>Loans</span><strong>{{ number_format($period->total_loan_repayments ?? 0, 2) }}</strong></span>
                    <span class="psb-chip psb-chip-strong"><span>Total required</span><strong>{{ number_format($period->total_amount_required ?? 0, 2) }}</strong></span>
                    <span class="psb-chip psb-chip-accent" id="selectedNetChip" hidden><span>Selected net</span><strong id="selectedNetValue">0.00</strong></span>
                </div>
                <div class="psb-controls">
                    <label class="psb-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="recordSearch" placeholder="Search staff name or ID" autocomplete="off" aria-label="Search staff">
                    </label>
                    <span class="psb-count" id="selectedCount">0 selected</span>
                    <button type="button" class="btn btn-sm btn-success psb-paid-btn" id="bulkMarkPaidBtn" disabled>
                        <i class="bi bi-cash-coin"></i> Mark selected as paid
                    </button>
                </div>
            </div>

            <form id="bulkMarkPaidForm" action="{{ route('hr.payroll.periods.records.mark-paid', $period->id) }}" method="POST" class="d-none">
                @csrf
                <div id="bulkMarkPaidInputs"></div>
            </form>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 44px;">
                                    <input type="checkbox" class="form-check-input" id="selectAllRecords" aria-label="Select all visible staff">
                                </th>
                                <th>Staff</th>
                                <th>Gross Salary</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="payrollRecordRows">
                            @foreach($period->payrollRecords as $record)
                                <tr data-record-row data-search="{{ strtolower(trim(($record->staff->name ?? '').' '.($record->staff->staff_id ?? ''))) }}" data-net="{{ number_format((float) $record->net_salary, 2, '.', '') }}">
                                    <td>
                                        <input type="checkbox" class="form-check-input record-check" value="{{ $record->id }}" aria-label="Select {{ $record->staff->name ?? 'staff' }}" @disabled(!in_array($record->status, ['approved', 'paid'], true)) title="{{ $record->status === 'draft' ? 'Approve before exporting or marking paid' : '' }}">
                                    </td>
                                    <td>
                                        @if($record->staff)
                                            <div class="fw-semibold">{{ $record->staff->name }}</div>
                                            <div class="small text-muted">{{ $record->staff->staff_id }}</div>
                                        @else
                                            <span class="text-muted">Staff #{{ $record->staff_id }}</span>
                                        @endif
                                    </td>
                                    <td>Ksh {{ number_format($record->gross_salary, 2) }}</td>
                                    <td>Ksh {{ number_format($record->total_deductions, 2) }}</td>
                                    <td><strong>Ksh {{ number_format($record->net_salary, 2) }}</strong></td>
                                    <td><span class="pill-badge {{ $record->status === 'approved' ? 'pill-success' : ($record->status === 'paid' ? 'pill-info' : ($record->status === 'cancelled' ? 'pill-danger' : 'pill-warning')) }}">{{ ucfirst($record->status) }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('hr.payroll.records.show', $record->id) }}" class="btn btn-sm btn-ghost-strong">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="noRecordsMatch" hidden>
                                <td colspan="7" class="text-center text-muted py-4">No staff match your search.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const card = document.getElementById('payrollRecordsCard');
        if (!card) {
            return;
        }

        const searchInput = document.getElementById('recordSearch');
        const selectAll = document.getElementById('selectAllRecords');
        const countLabel = document.getElementById('selectedCount');
        const netChip = document.getElementById('selectedNetChip');
        const netValue = document.getElementById('selectedNetValue');
        const bulkBtn = document.getElementById('bulkMarkPaidBtn');
        const bulkForm = document.getElementById('bulkMarkPaidForm');
        const bulkInputs = document.getElementById('bulkMarkPaidInputs');
        const noMatch = document.getElementById('noRecordsMatch');
        const rows = Array.from(card.querySelectorAll('tr[data-record-row]'));

        const fmt = (n) => n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const checkboxes = () => rows.map((r) => r.querySelector('.record-check')).filter((c) => c && !c.disabled);
        const isVisible = (checkbox) => checkbox.closest('tr').style.display !== 'none';
        const selectedBoxes = () => checkboxes().filter((c) => c.checked);

        function refresh() {
            const selected = selectedBoxes();
            const net = selected.reduce((sum, c) => sum + parseFloat(c.closest('tr').dataset.net || '0'), 0);
            const visible = checkboxes().filter(isVisible);

            countLabel.textContent = selected.length + ' selected';
            netValue.textContent = 'Ksh ' + fmt(net);
            netChip.hidden = selected.length === 0;
            bulkBtn.disabled = selected.length === 0;

            selectAll.checked = visible.length > 0 && visible.every((c) => c.checked);
            selectAll.indeterminate = !selectAll.checked && visible.some((c) => c.checked);
        }

        card.addEventListener('change', (event) => {
            if (event.target === selectAll) {
                checkboxes().filter(isVisible).forEach((c) => { c.checked = selectAll.checked; });
            }
            refresh();
        });

        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            let matches = 0;
            rows.forEach((row) => {
                const show = q === '' || (row.dataset.search || '').includes(q);
                row.style.display = show ? '' : 'none';
                if (show) matches++;
            });
            noMatch.hidden = matches > 0;
            refresh();
        });

        document.querySelectorAll('.js-selected-export').forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                const selected = selectedBoxes();
                if (selected.length === 0) {
                    window.alert('Select at least one staff member first, or use the "All staff" option.');
                    return;
                }
                const url = new URL(link.dataset.exportUrl, window.location.origin);
                selected.forEach((c) => url.searchParams.append('record_ids[]', c.value));
                window.location.href = url.toString();
            });
        });

        bulkBtn.addEventListener('click', () => {
            const selected = selectedBoxes();
            if (selected.length === 0) {
                return;
            }
            if (!window.confirm('Mark ' + selected.length + ' selected staff as paid? This updates their payslips only. It does not post to the general ledger.')) {
                return;
            }
            bulkInputs.innerHTML = '';
            selected.forEach((c) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'record_ids[]';
                input.value = c.value;
                bulkInputs.appendChild(input);
            });
            bulkForm.submit();
        });

        refresh();
    })();
</script>
@endpush
