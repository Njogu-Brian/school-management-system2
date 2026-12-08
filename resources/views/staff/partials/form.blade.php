@php
  $isEdit = isset($staff);
  $photoUrl = $isEdit ? ($staff->photo_url ?? '') : 'https://ui-avatars.com/api/?name='.urlencode(old('first_name','').' '.old('last_name','')).'&background=0D8ABC&color=fff&size=128';
  $statutoryDefaults = old('statutory_exemptions', $isEdit ? $staff->statutoryExemptionCodes() : []);
@endphp

<div class="card shadow-sm">
  <div class="card-body">
    <div class="row g-4">
      <div class="col-md-3">
        <label class="form-label d-block">Passport Photo</label>
        <div class="border rounded-3 p-3 text-center">
          <img id="photoPreview" src="{{ $photoUrl }}" class="rounded-circle mb-3" width="120" height="120" alt="photo" 
               onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($isEdit ? $staff->full_name : (old('first_name','').' '.old('last_name',''))) }}&background=0D8ABC&color=fff&size=120'">
          <input type="file" name="photo" accept="image/*" class="form-control" onchange="previewPhoto(this)">
          <div class="form-text">JPG/PNG, ≤ 2MB</div>
        </div>
      </div>

      <div class="col-md-9">
        <div class="row g-3">

          {{-- Identity --}}
          <div class="col-12"><h6 class="text-uppercase text-muted">Identity</h6></div>
          <div class="col-md-3">
            <label class="form-label">Staff ID</label>
            <input type="text" name="staff_id" class="form-control" value="{{ old('staff_id', $staff->staff_id ?? '') }}" placeholder="Auto if blank">
          </div>
          <div class="col-md-3">
            <label class="form-label">K40 / BioTime PIN</label>
            <input type="text" name="biometric_emp_code" class="form-control" value="{{ old('biometric_emp_code', $staff->biometric_emp_code ?? '') }}" placeholder="Must match BioTime emp code" inputmode="numeric">
            <div class="form-text">Must match BioTime employee ID. After adding or changing staff, run <code>biotime-sync-employees-from-erp.ps1</code> on the BioTime PC.</div>
          </div>
          <div class="col-md-3">
            <label class="form-label">First Name *</label>
            <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $staff->first_name ?? '') }}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Middle Name</label>
            <input type="text" name="middle_name" class="form-control" value="{{ old('middle_name', $staff->middle_name ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Last Name *</label>
            <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $staff->last_name ?? '') }}" required>
          </div>

          {{-- Contacts --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Contacts</h6></div>
          <div class="col-md-4">
            <label class="form-label">Work Email *</label>
            <input type="email" name="work_email" class="form-control" value="{{ old('work_email', $staff->work_email ?? '') }}" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Personal Email</label>
            <input type="email" name="personal_email" class="form-control" value="{{ old('personal_email', $staff->personal_email ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Phone Number *</label>
            <input type="text" name="phone_number" class="form-control" value="{{ old('phone_number', $staff->phone_number ?? '') }}" required>
          </div>

          {{-- Personal --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Personal</h6></div>
          <div class="col-md-3">
            <label class="form-label">ID Number *</label>
            <input type="text" name="id_number" class="form-control" value="{{ old('id_number', $staff->id_number ?? '') }}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $staff && $staff->date_of_birth ? $staff->date_of_birth->format('Y-m-d') : '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
              <option value="">—</option>
              @foreach(['male'=>'Male','female'=>'Female','other'=>'Other'] as $val=>$label)
                <option value="{{ $val }}" @selected(old('gender', $staff->gender ?? '') === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Marital Status</label>
            <input type="text" name="marital_status" class="form-control" value="{{ old('marital_status', $staff->marital_status ?? '') }}">
          </div>

          <div class="col-md-12">
            <label class="form-label">Residential Address</label>
            <input type="text" name="residential_address" class="form-control" value="{{ old('residential_address', $staff->residential_address ?? '') }}">
          </div>

          {{-- Emergency --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Emergency Contact</h6></div>
          <div class="col-md-4">
            <label class="form-label">Name</label>
            <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $staff->emergency_contact_name ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Relationship</label>
            <input type="text" name="emergency_contact_relationship" class="form-control" value="{{ old('emergency_contact_relationship', $staff->emergency_contact_relationship ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Phone</label>
            <input type="text" name="emergency_contact_phone" class="form-control" value="{{ old('emergency_contact_phone', $staff->emergency_contact_phone ?? '') }}">
          </div>

          {{-- HR --}}

            {{-- Access --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Access</h6></div>
          <div class="col-12">
            <label class="form-label">System Roles</label>
            @php
              $selectedRoleIds = collect(old('spatie_role_ids', isset($staff) ? ($staff->user?->roles?->pluck('id')->all() ?? []) : []))
                ->map(fn ($id) => (int) $id)
                ->all();
            @endphp
            <div class="border rounded p-3 bg-light">
              <div class="row g-2">
                @foreach($spatieRoles as $r)
                  <div class="col-md-4 col-sm-6">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox"
                             name="spatie_role_ids[]"
                             id="spatie_role_{{ $r->id }}"
                             value="{{ $r->id }}"
                             @checked(in_array((int) $r->id, $selectedRoleIds, true))>
                      <label class="form-check-label" for="spatie_role_{{ $r->id }}">{{ $r->name }}</label>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
            <div class="form-text">Select one or more roles (e.g. Teacher and Driver). Controls dashboard &amp; module access.</div>
          </div>

          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">HR</h6></div>
          <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="biometric_exempt" id="biometric_exempt" value="1"
                     @checked(old('biometric_exempt', $staff->biometric_exempt ?? false))>
              <label class="form-check-label" for="biometric_exempt">Exempt from gate attendance</label>
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <option value="">—</option>
              @foreach(\App\Models\Department::orderBy('name')->get() as $d)
                <option value="{{ $d->id }}" @selected(old('department_id', $staff->department_id ?? '')==$d->id)>{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Job Title</label>
            <select name="job_title_id" class="form-select">
              <option value="">—</option>
              @foreach(\App\Models\JobTitle::orderBy('name')->get() as $j)
                <option value="{{ $j->id }}" @selected(old('job_title_id', $staff->job_title_id ?? '')==$j->id)>{{ $j->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Category</label>
            <select name="staff_category_id" class="form-select">
              <option value="">—</option>
              @foreach(\App\Models\StaffCategory::orderBy('name')->get() as $c)
                <option value="{{ $c->id }}" @selected(old('staff_category_id', $staff->staff_category_id ?? '')==$c->id)>{{ $c->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Supervisors</label>
            @php
              $selectedSupervisorIds = old('supervisor_ids', isset($staff)
                ? array_values(array_unique(array_filter(array_merge(
                    $staff->supervisor_id ? [(int) $staff->supervisor_id] : [],
                    $staff->relationLoaded('supervisors')
                      ? $staff->supervisors->pluck('id')->map(fn ($id) => (int) $id)->all()
                      : $staff->supervisors()->pluck('staff_supervisor.supervisor_staff_id')->map(fn ($id) => (int) $id)->all()
                  ))))
                : []);
            @endphp
            <select name="supervisor_ids[]" class="form-select" multiple size="4">
              @foreach(($supervisors ?? \App\Models\Staff::active()->orderBy('first_name')->orderBy('last_name')->get()) as $sp)
                @if(!isset($staff) || $sp->id != $staff->id)
                  <option value="{{ $sp->id }}" @selected(in_array($sp->id, $selectedSupervisorIds, true))>{{ $sp->full_name }}</option>
                @endif
              @endforeach
            </select>
            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select more than one. The first selected is the primary supervisor.</small>
          </div>

          {{-- Employment Information --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Employment Information</h6></div>
          <div class="col-md-3">
            <label class="form-label">Hire Date</label>
            <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date', isset($staff) && $staff->hire_date ? $staff->hire_date->format('Y-m-d') : '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Employment Status</label>
            <select name="employment_status" class="form-select">
              <option value="active" @selected(old('employment_status', $staff->employment_status ?? 'active') === 'active')>Active</option>
              <option value="on_leave" @selected(old('employment_status', $staff->employment_status ?? '') === 'on_leave')>On Leave</option>
              <option value="suspended" @selected(old('employment_status', $staff->employment_status ?? '') === 'suspended')>Suspended</option>
              <option value="terminated" @selected(old('employment_status', $staff->employment_status ?? '') === 'terminated')>Terminated</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Employment Type</label>
            <select name="employment_type" class="form-select">
              <option value="full_time" @selected(old('employment_type', $staff->employment_type ?? 'full_time') === 'full_time')>Full Time</option>
              <option value="part_time" @selected(old('employment_type', $staff->employment_type ?? '') === 'part_time')>Part Time</option>
              <option value="contract" @selected(old('employment_type', $staff->employment_type ?? '') === 'contract')>Contract</option>
              <option value="intern" @selected(old('employment_type', $staff->employment_type ?? '') === 'intern')>Intern</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Termination Date</label>
            <input type="date" name="termination_date" class="form-control" value="{{ old('termination_date', isset($staff) && $staff->termination_date ? $staff->termination_date->format('Y-m-d') : '') }}">
          </div>
          <div class="col-md-6">
            <label class="form-label">Contract Start Date</label>
            <input type="date" name="contract_start_date" class="form-control" value="{{ old('contract_start_date', isset($staff) && $staff->contract_start_date ? $staff->contract_start_date->format('Y-m-d') : '') }}">
          </div>
          <div class="col-md-6">
            <label class="form-label">Contract End Date</label>
            <input type="date" name="contract_end_date" class="form-control" value="{{ old('contract_end_date', isset($staff) && $staff->contract_end_date ? $staff->contract_end_date->format('Y-m-d') : '') }}">
          </div>

          @if(\App\Support\NavAccess::canSeeSalaries())
          {{-- Statutory/Bank --}}
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Statutory & Bank</h6></div>
          <div class="col-md-3">
            <label class="form-label">KRA PIN</label>
            <input type="text" name="kra_pin" class="form-control" value="{{ old('kra_pin', $staff->kra_pin ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">NSSF</label>
            <input type="text" name="nssf" class="form-control" value="{{ old('nssf', $staff->nssf ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">NHIF</label>
            <input type="text" name="nhif" class="form-control" value="{{ old('nhif', $staff->nhif ?? '') }}">
          </div>
          @php
            $selectedBankId = old('bank_id', $staff->bank_id ?? null);
            $selectedBranchId = old('bank_branch_id', $staff->bank_branch_id ?? null);
            $banksForSelect = $banks ?? collect();
            $branchesForSelect = collect();
            if ($selectedBankId) {
                $branchesForSelect = $banksForSelect->firstWhere('id', (int) $selectedBankId)?->branches ?? collect();
            }
          @endphp
          <div class="col-md-4">
            <label class="form-label">Bank</label>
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
          <div class="col-md-4">
            <label class="form-label">Bank Branch</label>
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
            <div class="form-text">Branches follow the I&amp;M Bank List used for salary upload.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Bank Account</label>
            <input type="text" name="bank_account" class="form-control" value="{{ old('bank_account', $staff->bank_account ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select">
              @php($pm = old('payment_method', $staff->payment_method ?? 'bank'))
              <option value="bank" {{ $pm === 'bank' ? 'selected' : '' }}>Bank</option>
              <option value="mpesa" {{ $pm === 'mpesa' ? 'selected' : '' }}>MPESA</option>
            </select>
            <div class="form-text">MPESA staff are excluded from IM Bank upload.</div>
          </div>

          <div class="col-12 pt-2">
            <h6 class="text-uppercase text-muted">Statutory Exemptions</h6>
            <p class="small text-muted mb-2">
              Staff with a KRA PIN are eligible for PAYE and Housing Levy by default.
              Only tick PAYE / Housing Levy here for a true exemption.
              PAYE of 0 after the KSh 2,400 personal relief is not an exemption.
            </p>
          </div>
          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="statutory_exemptions[]" value="nssf" id="exempt_nssf"
                {{ in_array('nssf', $statutoryDefaults ?? []) ? 'checked' : '' }}>
              <label class="form-check-label" for="exempt_nssf">
                Exempt from NSSF
              </label>
            </div>
            <div class="form-text">No NSSF will be deducted through payroll.</div>
          </div>
          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="statutory_exemptions[]" value="shif" id="exempt_shif"
                {{ in_array('shif', $statutoryDefaults ?? []) ? 'checked' : '' }}>
              <label class="form-check-label" for="exempt_shif">
                Exempt from SHIF
              </label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="statutory_exemptions[]" value="housing_levy" id="exempt_housing"
                {{ in_array('housing_levy', $statutoryDefaults ?? []) ? 'checked' : '' }}>
              <label class="form-check-label" for="exempt_housing">
                Exempt from Housing Levy
              </label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="statutory_exemptions[]" value="paye" id="exempt_paye"
                {{ in_array('paye', $statutoryDefaults ?? []) ? 'checked' : '' }}>
              <label class="form-check-label" for="exempt_paye">
                Exempt from PAYE
              </label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="statutory_exemptions[]" value="nhif" id="exempt_nhif"
                {{ in_array('nhif', $statutoryDefaults ?? []) ? 'checked' : '' }}>
              <label class="form-check-label" for="exempt_nhif">
                Exempt from NHIF (legacy)
              </label>
            </div>
          </div>

          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Salary</h6></div>
          <div class="col-md-6">
            <label class="form-label">Basic Salary</label>
            <input type="number" name="basic_salary" class="form-control" value="{{ old('basic_salary', $staff->basic_salary ?? '') }}" step="0.01" min="0" placeholder="0.00">
            <div class="form-text">Will create/update salary structure automatically if provided</div>
          </div>
          @endif
          <div class="col-12 pt-2"><h6 class="text-uppercase text-muted">Workload</h6></div>
          <div class="col-md-6">
            <label class="form-label">Max Lessons Per Week</label>
            <input type="number" name="max_lessons_per_week" class="form-control" value="{{ old('max_lessons_per_week', $staff->max_lessons_per_week ?? '') }}" min="0" placeholder="40">
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  function previewPhoto(input){
    if(!input.files || !input.files[0]) return;
    const file = input.files[0];
    const allowed = ['image/jpeg','image/png','image/jpg'];
    if(!allowed.includes(file.type)) { alert('Only JPG/PNG allowed'); input.value=''; return; }
    if(file.size > 2*1024*1024) { alert('Image must be 2MB or smaller.'); input.value=''; return; }
    const reader = new FileReader();
    reader.onload = e => document.getElementById('photoPreview').src = e.target.result;
    reader.readAsDataURL(file);
  }

  (function () {
    const bankSelect = document.getElementById('staff_bank_id');
    const branchSelect = document.getElementById('staff_bank_branch_id');
    const bankName = document.getElementById('staff_bank_name');
    const bankBranch = document.getElementById('staff_bank_branch');
    if (!bankSelect || !branchSelect) return;

    function syncHiddenFromSelects() {
      const bankOpt = bankSelect.options[bankSelect.selectedIndex];
      const branchOpt = branchSelect.options[branchSelect.selectedIndex];
      if (bankName) bankName.value = bankOpt && bankOpt.value ? (bankOpt.dataset.display || bankOpt.text.trim()) : '';
      if (bankBranch) bankBranch.value = branchOpt && branchOpt.value ? (branchOpt.dataset.label || branchOpt.text.trim()) : '';
    }

    async function loadBranches(bankId, selectedBranchId) {
      branchSelect.innerHTML = '<option value="">— Select branch —</option>';
      if (!bankId) {
        syncHiddenFromSelects();
        return;
      }
      const base = branchSelect.dataset.branchesUrl;
      if (!base) return;
      try {
        const res = await fetch(base + '?bank_id=' + encodeURIComponent(bankId), {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!res.ok) return;
        const data = await res.json();
        (data.branches || []).forEach(function (b) {
          const opt = document.createElement('option');
          opt.value = b.id;
          opt.textContent = b.label;
          opt.dataset.label = b.label;
          if (selectedBranchId && String(selectedBranchId) === String(b.id)) {
            opt.selected = true;
          }
          branchSelect.appendChild(opt);
        });
      } catch (e) {}
      syncHiddenFromSelects();
    }

    bankSelect.addEventListener('change', function () {
      syncHiddenFromSelects();
      loadBranches(bankSelect.value, null);
    });
    branchSelect.addEventListener('change', syncHiddenFromSelects);
    syncHiddenFromSelects();
  })();
</script>
@endpush
