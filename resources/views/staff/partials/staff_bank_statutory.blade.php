@php
  $selectedBankId = old('bank_id', $staff->bank_id ?? null);
  $selectedBranchId = old('bank_branch_id', $staff->bank_branch_id ?? null);
  $banksForSelect = $banks ?? \App\Models\Bank::active()->with(['branches' => fn ($q) => $q->active()->orderBy('name')])->orderBy('sort_order')->orderBy('name')->get();
  $branchesForSelect = collect();
  if ($selectedBankId) {
      $branchesForSelect = $banksForSelect->firstWhere('id', (int) $selectedBankId)?->branches ?? collect();
  }
@endphp
<h5 class="mt-4">Bank & Statutory Details</h5>
<div class="row">
    <div class="col-md-3 mb-3">
        <label>KRA PIN</label>
        <input type="text" name="kra_pin" class="form-control"
               value="{{ old('kra_pin',$staff->kra_pin ?? '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>NSSF</label>
        <input type="text" name="nssf" class="form-control"
               value="{{ old('nssf',$staff->nssf ?? '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>NHIF</label>
        <input type="text" name="nhif" class="form-control"
               value="{{ old('nhif',$staff->nhif ?? '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>Bank</label>
        <select name="bank_id" id="staff_bank_id" class="form-select">
            <option value="">— Select bank —</option>
            @foreach($banksForSelect as $bank)
                <option value="{{ $bank->id }}"
                        data-display="{{ $bank->display_name }}"
                        {{ (string) $selectedBankId === (string) $bank->id ? 'selected' : '' }}>
                    {{ $bank->display_name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="bank_name" id="staff_bank_name" value="{{ old('bank_name', $staff->bank_name ?? '') }}">
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label>Bank Branch</label>
        <select name="bank_branch_id" id="staff_bank_branch_id" class="form-select"
                data-branches-url="{{ route('staff.bank-branches') }}">
            <option value="">— Select branch —</option>
            @foreach($branchesForSelect as $branch)
                <option value="{{ $branch->id }}"
                        data-label="{{ $branch->label }}"
                        {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                    {{ $branch->label }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="bank_branch" id="staff_bank_branch" value="{{ old('bank_branch', $staff->bank_branch ?? '') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label>Bank Account</label>
        <input type="text" name="bank_account" class="form-control"
               value="{{ old('bank_account',$staff->bank_account ?? '') }}">
    </div>
</div>
