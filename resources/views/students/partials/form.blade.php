@php
  // $mode = 'create' | 'edit'
  // expects: $classrooms, $streams, $categories, $trips, $dropOffPoints
  // optional: $student, $familyMembers (only on edit)
  $s = $student ?? null;
  $siblingDisplay = '';
  if ($mode === 'edit' && isset($familyMembers) && count($familyMembers)) {
      $sib = collect($familyMembers)->first();
      if ($sib) {
          $siblingDisplay = trim(($sib->admission_number ?? '') . ' — ' . ($sib->full_name ?? ''));
      }
  }
@endphp

@csrf
@if($mode === 'edit') @method('PUT') @endif

<div class="card-body student-form-body">

  @if($mode === 'create')
    @php $sessionMatches = session('duplicate_matches', []); @endphp
    <div id="duplicate-confirm-wrap" class="alert {{ !empty($sessionMatches) ? 'alert-warning' : 'alert-warning d-none' }}" role="alert">
      <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Possible duplicate admission</div>
      <p class="small mb-2" id="duplicate-confirm-message">A matching student or application was found. Review below before creating a new record.</p>
      <div id="duplicate-match-list">
        @include('students.partials.duplicate_matches', ['matches' => $sessionMatches])
      </div>
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" name="confirm_duplicate" value="1" id="confirm_duplicate" @checked(old('confirm_duplicate'))>
        <label class="form-check-label" for="confirm_duplicate">This is a different child (for example twins). Create a new admission anyway.</label>
      </div>
    </div>
  @endif

  {{-- IDENTIFIERS --}}
  <h6 class="text-uppercase text-muted mb-3"><i class="bi bi-upc-scan me-1"></i> Identifiers</h6>
  <div class="row g-3">
    <div class="col-md-3">
      <label class="form-label">Admission Number</label>
      <input type="text" name="admission_number"
             value="{{ old('admission_number', $s->admission_number ?? '') }}"
             class="form-control @error('admission_number') is-invalid @enderror"
             placeholder="{{ $mode==='create' ? 'Leave blank to auto-generate' : '' }}">
      @error('admission_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-9">
      <label class="form-label">Link to sibling family <span class="badge bg-info">Optional</span></label>
      <div class="input-group">
        <input type="text" id="family_link_display"
               value="{{ $siblingDisplay }}"
               class="form-control" placeholder="No sibling selected" readonly>
        <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#familySearchModal">
          <i class="bi bi-search"></i> Search sibling
        </button>
        <button class="btn btn-outline-danger" type="button" id="familyClear" title="Clear sibling link"><i class="bi bi-x"></i></button>
      </div>
      <div class="form-text">
        Search an existing student to join their family. Parent details are copied into this form (you can still edit them). On save, both children share the same family and parent record.
      </div>
      <div id="siblingLinkBanner" class="student-sibling-banner" role="status" aria-live="polite"></div>
      <input type="hidden" name="family_id" id="family_id" value="{{ old('family_id', $s->family_id ?? '') }}">
      <input type="hidden" name="copy_family_from_student_id" id="copy_family_from_student_id" value="{{ old('copy_family_from_student_id') }}">
      @error('family_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      @error('copy_family_from_student_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
  </div>

  <hr class="my-4">

  {{-- STUDENT --}}
  <h6 class="text-uppercase text-muted mb-3">Student Information</h6>
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label">First Name <span class="text-danger">*</span></label>
      <input type="text" name="first_name" value="{{ old('first_name', $s->first_name ?? '') }}" class="form-control @error('first_name') is-invalid @enderror" required>
      @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
      <label class="form-label">Middle Name</label>
      <input type="text" name="middle_name" value="{{ old('middle_name', $s->middle_name ?? '') }}" class="form-control @error('middle_name') is-invalid @enderror">
      @error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
      <label class="form-label">Last Name <span class="text-danger">*</span></label>
      <input type="text" name="last_name" value="{{ old('last_name', $s->last_name ?? '') }}" class="form-control @error('last_name') is-invalid @enderror" required>
      @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
      <label class="form-label">Gender <span class="text-danger">*</span></label>
      <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
        @php $g = old('gender', $s->gender ?? ''); @endphp
        <option value="">Select</option>
    <option value="male"   @selected($g==='male')>Male</option>
    <option value="female" @selected($g==='female')>Female</option>
    <option value="other"  @selected($g==='other')>Other</option>
      </select>
      @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  <div class="col-md-3">
    <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
    <input type="date" name="dob" value="{{ old('dob', $s && $s->dob ? (\Carbon\Carbon::parse($s->dob)->format('Y-m-d')) : '') }}" class="form-control @error('dob') is-invalid @enderror" required>
    @error('dob')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
    <div class="col-md-3">
      <label class="form-label">NEMIS Number</label>
      <input type="text" name="nemis_number" value="{{ old('nemis_number', $s->nemis_number ?? '') }}" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label">KNEC Assessment No. / KCPE Index No.</label>
      <input type="text" name="knec_assessment_number" value="{{ old('knec_assessment_number', $s->knec_assessment_number ?? '') }}" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label">KCPE / KJSEA Year</label>
      <input type="number" name="kcpe_kjsea_year" min="1990" max="{{ now()->year + 1 }}" value="{{ old('kcpe_kjsea_year', $s->kcpe_kjsea_year ?? '') }}" class="form-control" placeholder="e.g. 2024">
      <div class="form-text">School use only. Parents do not see this on the update link.</div>
    </div>
  </div>

  <hr class="my-4">

  <h6 class="text-uppercase text-muted mb-3">KEMIS Learner &amp; Birth Details</h6>
  <div class="row g-3">
    @include('students.partials.kemis_learner_fields', [
      'student' => $s,
      'htmlPrefix' => '',
      'oldPrefix' => '',
      'fieldIdSuffix' => 'admin',
    ])
  </div>

  <hr class="my-4">

  {{-- EXTENDED DEMOGRAPHICS --}}
<h6 class="text-uppercase text-muted mb-3">Class & Category</h6>
<div class="row g-3">
<div class="col-md-4">
  <label class="form-label">Classroom <span class="text-danger">*</span></label>
  <select name="classroom_id" class="form-select @error('classroom_id') is-invalid @enderror" required id="classroom_id">
    <option value="">Select</option>
    @foreach($classrooms as $c)
      <option value="{{ $c->id }}" @selected(old('classroom_id', $s->classroom_id ?? '') == $c->id)>{{ $c->name }}</option>
    @endforeach
  </select>
  @error('classroom_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4" id="stream-field-wrapper">
  <label class="form-label">Stream</label>
    <select name="stream_id" class="form-select @error('stream_id') is-invalid @enderror" id="stream_id">
    <option value="">Select Stream</option>
  </select>
  @error('stream_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  <div class="form-text text-muted" id="stream-hint"></div>
</div>
  <div class="col-md-4">
    <label class="form-label">Category <span class="text-danger">*</span></label>
    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
      <option value="">Select</option>
      @foreach($categories as $cat)
        <option value="{{ $cat->id }}" @selected(old('category_id', $s->category_id ?? '') == $cat->id)>{{ $cat->name }}</option>
      @endforeach
    </select>
    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="row g-3 mt-2" id="previous-school-section">
  <div class="col-md-6">
    <label class="form-label">Previous Schools</label>
    <textarea name="previous_schools" class="form-control" rows="2" placeholder="List previous schools (one per line or JSON format)">{{ old('previous_schools', $s->previous_schools ?? '') }}</textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label">Transfer Reason</label>
    <textarea name="transfer_reason" class="form-control" rows="2">{{ old('transfer_reason', $s->transfer_reason ?? '') }}</textarea>
  </div>
  <div class="col-12 text-muted small">Only required for classes above Creche/Foundation (currently shown for all).</div>
</div>

<hr class="my-4">

  {{-- MEDICAL INFORMATION --}}
  <h6 class="text-uppercase text-muted mb-3">Medical Information</h6>
  <div class="row g-3">
    <div class="col-md-6">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="has_allergies" value="1" id="has_allergies" @checked(old('has_allergies', $s->has_allergies ?? false))>
        <label class="form-check-label" for="has_allergies">Has allergies?</label>
      </div>
      <textarea name="allergies_notes" class="form-control mt-2" rows="2" placeholder="Specify allergies (if any)">{{ old('allergies_notes', $s->allergies_notes ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_fully_immunized" value="1" id="is_fully_immunized" @checked(old('is_fully_immunized', $s->is_fully_immunized ?? false))>
        <label class="form-check-label" for="is_fully_immunized">Fully immunized?</label>
      </div>
      <label class="form-label mt-3">Preferred Hospital/Facility</label>
      <input type="text" name="preferred_hospital" value="{{ old('preferred_hospital', $s->preferred_hospital ?? '') }}" class="form-control" placeholder="e.g., ABC Medical Center">
    </div>
    <div class="col-md-12">
      <label class="form-label">Allergies</label>
      <textarea name="allergies" class="form-control" rows="2" placeholder="List any allergies">{{ old('allergies', $s->allergies ?? '') }}</textarea>
    </div>
    <div class="col-md-12">
      <label class="form-label">Chronic Conditions</label>
      <textarea name="chronic_conditions" class="form-control" rows="2" placeholder="List any chronic medical conditions">{{ old('chronic_conditions', $s->chronic_conditions ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
      <label class="form-label">Emergency Contact Name</label>
      <small class="text-muted d-block mb-1">Person we call if parents/guardians cannot be reached.</small>
      <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $s->emergency_contact_name ?? '') }}" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Emergency Phone</label>
      <div class="input-group">
        @php
          $emergencyCountryCode = old('emergency_contact_country_code', '+254');
          $emergencyLocalPhone = extract_local_phone(old('emergency_contact_phone', $s->emergency_contact_phone ?? ''), $emergencyCountryCode);
        @endphp
        <select name="emergency_contact_country_code" class="form-select" style="max-width:170px">
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($emergencyCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $emergencyLocalPhone) }}" class="form-control" placeholder="Digits only">
      </div>
      <div class="form-text">Pick the country code first; then enter the local digits only.</div>
    </div>
  </div>

<hr class="my-4">

{{-- SPECIAL NEEDS --}}
<h6 class="text-uppercase text-muted mb-3">Special Needs Notes</h6>
<div class="row g-3">
  <div class="col-md-12">
    <label class="form-label">Special Needs Description</label>
    <textarea name="special_needs_description" class="form-control" rows="2">{{ old('special_needs_description', $s->special_needs_description ?? '') }}</textarea>
  </div>
  <div class="col-md-12">
    <label class="form-label">Learning Disabilities</label>
    <textarea name="learning_disabilities" class="form-control" rows="2">{{ old('learning_disabilities', $s->learning_disabilities ?? '') }}</textarea>
  </div>
</div>

  {{-- TRANSPORT --}}
  @php
    $assignment = $s?->assignment;
    $needsTransportOld = old('needs_transport');
    $needsTransportYes = $needsTransportOld === '1' || $needsTransportOld === 1 || $needsTransportOld === true;
    $needsTransportNo = $needsTransportOld === '0' || $needsTransportOld === 0;
    if ($needsTransportOld === null && $s) {
        $needsTransportYes = (bool) (
            $assignment?->morning_trip_id
            || $assignment?->evening_trip_id
            || $assignment?->morning_drop_off_point_id
            || $assignment?->evening_drop_off_point_id
            || $s->drop_off_point_id
            || $s->trip_id
        );
        $needsTransportNo = ! $needsTransportYes;
    }
    $morningTrips = collect($trips ?? [])->filter(fn ($t) => ($t->assignmentLeg() ?? null) !== 'evening');
    $eveningTrips = collect($trips ?? [])->filter(fn ($t) => ($t->assignmentLeg() ?? null) !== 'morning');
    $ownMeansPoint = collect($dropOffPoints ?? [])->first(fn ($p) => $p->isOwnMeans());
    $ownMeansId = $ownMeansPoint?->id;
  @endphp
  <h6 class="text-uppercase text-muted mb-3">Transport</h6>
  <div class="row g-3">
    <div class="col-md-12">
      <label class="form-label fw-semibold">Does this student need school transport? <span class="text-danger">*</span></label>
      <div class="d-flex gap-4">
        <div class="form-check">
          <input class="form-check-input" type="radio" name="needs_transport" id="needs_transport_yes" value="1" required @checked($needsTransportYes)>
          <label class="form-check-label" for="needs_transport_yes">Yes</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="needs_transport" id="needs_transport_no" value="0" required @checked($needsTransportNo)>
          <label class="form-check-label" for="needs_transport_no">No</label>
        </div>
      </div>
    </div>

    <div class="col-md-6 transport-field">
      <label class="form-label" for="morning_drop_off_point_id">Morning pickup <span class="text-danger">*</span></label>
      <select name="morning_drop_off_point_id" id="morning_drop_off_point_id" class="form-select">
        <option value="">Select pickup point</option>
        @foreach (($dropOffPoints ?? []) as $p)
          <option value="{{ $p->id }}" @selected(old('morning_drop_off_point_id', $assignment?->morning_drop_off_point_id ?? $s?->drop_off_point_id ?? '')==$p->id)>{{ $p->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-6 transport-field">
      <label class="form-label" for="morning_trip_id">Morning trip <span class="text-danger">*</span></label>
      <select name="morning_trip_id" id="morning_trip_id" class="form-select">
        @include('student_assignments.partials.trip_options', [
            'trips' => $morningTrips,
            'selected' => old('morning_trip_id', $assignment?->morning_trip_id),
            'placeholder' => 'Select morning trip',
        ])
      </select>
      <div class="form-text">Not required if morning pickup is OWN MEANS.</div>
    </div>
    <div class="col-md-6 transport-field">
      <label class="form-label" for="evening_drop_off_point_id">Evening drop-off <span class="text-danger">*</span></label>
      <select name="evening_drop_off_point_id" id="evening_drop_off_point_id" class="form-select">
        <option value="">Select drop-off point</option>
        @foreach (($dropOffPoints ?? []) as $p)
          <option value="{{ $p->id }}" @selected(old('evening_drop_off_point_id', $assignment?->evening_drop_off_point_id ?? $s?->drop_off_point_id ?? '')==$p->id)>{{ $p->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-6 transport-field">
      <label class="form-label" for="evening_trip_id">Evening trip <span class="text-danger">*</span></label>
      <select name="evening_trip_id" id="evening_trip_id" class="form-select">
        @include('student_assignments.partials.trip_options', [
            'trips' => $eveningTrips,
            'selected' => old('evening_trip_id', $assignment?->evening_trip_id),
            'placeholder' => 'Select evening trip',
        ])
      </select>
      <div class="form-text">Not required if evening drop-off is OWN MEANS.</div>
    </div>
    <div class="col-md-4 transport-field">
      <label class="form-label" for="transport_fee_amount">Transport amount (KES / term) <span class="text-danger">*</span></label>
      <input type="number" step="0.01" min="0" name="transport_fee_amount" id="transport_fee_amount" class="form-control"
             value="{{ old('transport_fee_amount', ($transportFee ?? null)?->amount ?? '') }}" placeholder="0 is allowed">
      <div class="form-text">Required when transport is Yes. Zero is allowed (for example own means or waived fee).</div>
    </div>
  </div>

  <hr class="my-4">

  {{-- DOCUMENTS --}}
  <h6 class="text-uppercase text-muted mb-3">Documents</h6>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Passport Photo</label>
      <input type="file" name="photo" class="form-control" accept="image/*">
      @if($s?->photo_path)
        <div class="small mt-1"><a target="_blank" href="{{ storage_public_url($s->photo_path) ?? asset('storage/'.$s->photo_path) }}">Current file</a></div>
      @endif
    </div>
    <div class="col-md-6">
      <label class="form-label">Birth Certificate</label>
      <input type="file" name="birth_certificate" class="form-control" accept=".pdf,image/*">
      @if($s?->birth_certificate_path)
        @php $birthCertUrl = storage_private_url($s->birth_certificate_path); @endphp
        <div class="small mt-1"><a target="_blank" href="{{ $birthCertUrl ?? asset('storage/'.$s->birth_certificate_path) }}">Current file</a></div>
      @endif
    </div>
  </div>

  <hr class="my-4">

  {{-- PARENT / GUARDIAN --}}
  <h6 class="text-uppercase text-muted mb-3">Parent / Guardian</h6>
  <p class="small text-muted">Complete all father details or all mother details (ID document upload is optional). Guardian is optional.</p>
  @php $p = $s->parent ?? null; @endphp
  <div class="row g-3">
    <div class="col-md-3">
      <label class="form-label">Marital Status</label>
      <select name="marital_status" class="form-select">
        <option value="">Select</option>
        <option value="married" @selected(old('marital_status', $p->marital_status ?? '')=='married')>Married</option>
        <option value="single_parent" @selected(old('marital_status', $p->marital_status ?? '')=='single_parent')>Single Parent</option>
        <option value="co_parenting" @selected(old('marital_status', $p->marital_status ?? '')=='co_parenting')>Co-parenting</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">School notifications (SMS / email / WhatsApp)</label>
      <select name="school_notifications_muted_parent" class="form-select">
        <option value="" @selected(old('school_notifications_muted_parent', $p->school_notifications_muted_parent ?? '') === '' || old('school_notifications_muted_parent', $p->school_notifications_muted_parent ?? '') === null)>Both parents</option>
        <option value="father" @selected(old('school_notifications_muted_parent', $p->school_notifications_muted_parent ?? '') === 'father')>Do not notify father (mother only)</option>
        <option value="mother" @selected(old('school_notifications_muted_parent', $p->school_notifications_muted_parent ?? '') === 'mother')>Do not notify mother (father only)</option>
      </select>
      <div class="form-text">Only one parent can be excluded; the other must have phone, WhatsApp, or email. Guardian never receives school messages and cannot sign in to the app.</div>
    </div>
    {{-- Father --}}
    @include('students.partials.kemis_parent_identity_fields', ['slot' => 'father', 'parent' => $p, 'title' => 'Father'])
    <div class="col-md-3"><label class="form-label">Phone</label>
      <div class="input-group">
        <select name="father_phone_country_code" class="form-select" style="max-width:170px">
          @php
            $fatherCountryCode = old('father_phone_country_code', $p->father_phone_country_code ?? '+254');
            // Normalize country code
            $fatherCountryCode = strtolower($fatherCountryCode) === '+ke' || strtolower($fatherCountryCode) === 'ke' ? '+254' : $fatherCountryCode;
            $fatherLocalPhone = extract_local_phone($p->father_phone ?? '', $fatherCountryCode);
          @endphp
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($fatherCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="father_phone" value="{{ old('father_phone', $fatherLocalPhone) }}" class="form-control" placeholder="7XXXXXXXX">
      </div>
    </div>
    <div class="col-md-3"><label class="form-label">WhatsApp</label>
      <div class="input-group">
        <select name="father_whatsapp_country_code" class="form-select" style="max-width:170px" disabled>
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($fatherCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="father_whatsapp" value="{{ old('father_whatsapp', extract_local_phone($p->father_whatsapp ?? '', $fatherCountryCode)) }}" class="form-control" placeholder="Same code as phone">
      </div>
      <small class="text-muted">Uses same country code as phone</small>
    </div>
    <div class="col-md-3"><label class="form-label">Email</label>
      <input type="email" name="father_email" value="{{ old('father_email', $p->father_email ?? '') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">ID Document (upload)</label>
      <input type="file" name="father_id_document" class="form-control" accept=".pdf,image/*">
      @if($p?->father_id_document)
        @php $fatherIdUrl = storage_private_url($p->father_id_document); @endphp
        <div class="small mt-1"><a target="_blank" href="{{ $fatherIdUrl ?? asset('storage/'.$p->father_id_document) }}">Current file</a></div>
      @endif
    </div>

    {{-- Mother --}}
    @include('students.partials.kemis_parent_identity_fields', ['slot' => 'mother', 'parent' => $p, 'title' => 'Mother'])
    <div class="col-md-3"><label class="form-label">Phone</label>
      <div class="input-group">
        <select name="mother_phone_country_code" class="form-select" style="max-width:170px">
          @php
            $motherCountryCode = old('mother_phone_country_code', $p->mother_phone_country_code ?? '+254');
            // Normalize country code
            $motherCountryCode = strtolower($motherCountryCode) === '+ke' || strtolower($motherCountryCode) === 'ke' ? '+254' : $motherCountryCode;
            $motherLocalPhone = extract_local_phone($p->mother_phone ?? '', $motherCountryCode);
          @endphp
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($motherCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="mother_phone" value="{{ old('mother_phone', $motherLocalPhone) }}" class="form-control" placeholder="7XXXXXXXX">
      </div>
    </div>
    <div class="col-md-3"><label class="form-label">WhatsApp</label>
      <div class="input-group">
        <select name="mother_whatsapp_country_code" class="form-select" style="max-width:170px" disabled>
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($motherCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="mother_whatsapp" value="{{ old('mother_whatsapp', extract_local_phone($p->mother_whatsapp ?? '', $motherCountryCode)) }}" class="form-control" placeholder="Same code as phone">
      </div>
      <small class="text-muted">Uses same country code as phone</small>
    </div>
    <div class="col-md-3"><label class="form-label">Email</label>
      <input type="email" name="mother_email" value="{{ old('mother_email', $p->mother_email ?? '') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">ID Document (upload)</label>
      <input type="file" name="mother_id_document" class="form-control" accept=".pdf,image/*">
      @if($p?->mother_id_document)
        @php $motherIdUrl = storage_private_url($p->mother_id_document); @endphp
        <div class="small mt-1"><a target="_blank" href="{{ $motherIdUrl ?? asset('storage/'.$p->mother_id_document) }}">Current file</a></div>
      @endif
    </div>

    {{-- Guardian --}}
    @include('students.partials.kemis_parent_identity_fields', ['slot' => 'guardian', 'parent' => $p, 'title' => 'Guardian / extra contact (info only — no app login or school messages)', 'showRelationship' => true])
    <div class="col-md-3"><label class="form-label">Phone</label>
      <div class="input-group">
        <select name="guardian_phone_country_code" class="form-select" style="max-width:170px">
          @php
            $guardianCountryCode = old('guardian_phone_country_code', $p->guardian_phone_country_code ?? '+254');
            // Normalize country code
            $guardianCountryCode = strtolower($guardianCountryCode) === '+ke' || strtolower($guardianCountryCode) === 'ke' ? '+254' : $guardianCountryCode;
            $guardianLocalPhone = extract_local_phone($p->guardian_phone ?? '', $guardianCountryCode);
          @endphp
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($guardianCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $guardianLocalPhone) }}" class="form-control" placeholder="7XXXXXXXX">
      </div>
    </div>
    <div class="col-md-3"><label class="form-label">WhatsApp</label>
      <div class="input-group">
        <select name="guardian_whatsapp_country_code" class="form-select" style="max-width:170px" disabled>
          @foreach(($countryCodes ?? [['code'=>'+254','label'=>'Kenya (+254)']]) as $cc)
            <option value="{{ $cc['code'] }}" @selected($guardianCountryCode == $cc['code'])>{{ $cc['label'] }}</option>
          @endforeach
        </select>
        <input type="text" name="guardian_whatsapp" value="{{ old('guardian_whatsapp', extract_local_phone($p->guardian_whatsapp ?? '', $guardianCountryCode)) }}" class="form-control" placeholder="Same code as phone">
      </div>
      <small class="text-muted">Uses same country code as phone</small>
    </div>
    <div class="col-md-3"><label class="form-label">Email</label>
      <input type="email" name="guardian_email" value="{{ old('guardian_email', $p->guardian_email ?? '') }}" class="form-control"></div>
    <div class="col-md-6">
      <label class="form-label">Residential Area <span class="text-danger">*</span></label>
      <input type="text" name="residential_area" value="{{ old('residential_area', $s->residential_area ?? '') }}" class="form-control" placeholder="Estate / Area" required>
    </div>
  </div>

  {{-- SIBLINGS LIST (edit mode) --}}
  @if($mode==='edit' && !empty($familyMembers))
    <hr class="my-4">
    <h6 class="text-uppercase text-muted mb-3">Mapped Siblings</h6>
    @if(count($familyMembers))
      <div class="d-flex flex-wrap gap-2">
        @foreach($familyMembers as $fm)
          <a href="{{ route('students.show', $fm->id) }}" class="badge bg-light border text-dark text-decoration-none">
            {{ $fm->admission_number }} — {{ $fm->full_name }}
          </a>
        @endforeach
      </div>
      <div class="form-text">Siblings are students sharing the same Family ID.</div>
    @else
      <div class="text-muted">No siblings mapped yet.</div>
    @endif
  @endif

  {{-- STATUS & LIFECYCLE --}}
  @if($mode === 'edit')
  <hr class="my-4">
  <h6 class="text-uppercase text-muted mb-3">Status & Lifecycle</h6>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="active" @selected(old('status', $s->status ?? 'active')=='active')>Active</option>
        <option value="inactive" @selected(old('status', $s->status ?? '')=='inactive')>Inactive</option>
        <option value="graduated" @selected(old('status', $s->status ?? '')=='graduated')>Graduated</option>
        <option value="transferred" @selected(old('status', $s->status ?? '')=='transferred')>Transferred</option>
        <option value="expelled" @selected(old('status', $s->status ?? '')=='expelled')>Expelled</option>
        <option value="suspended" @selected(old('status', $s->status ?? '')=='suspended')>Suspended</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Enrolment date</label>
      <input type="date" name="admission_date" class="form-control" value="{{ old('admission_date', $s->admission_date?->toDateString() ?? '') }}">
    </div>
    <div class="col-md-3">
      <label class="form-label">Joining year</label>
      @php
        $editJoinYear = (int) old('enrollment_year', $s->enrollment_year ?? (get_current_academic_year() ?? date('Y')));
        $editJoinYears = range($editJoinYear - 2, $editJoinYear + 2);
      @endphp
      <select name="enrollment_year" class="form-select">
        <option value="">—</option>
        @foreach($editJoinYears as $y)
          <option value="{{ $y }}" @selected((int) old('enrollment_year', $s->enrollment_year) === (int) $y)>{{ $y }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Joining term</label>
      <select name="enrollment_term" class="form-select">
        <option value="">—</option>
        @foreach([1, 2, 3] as $t)
          <option value="{{ $t }}" @selected((int) old('enrollment_term', $s->enrollment_term) === $t)>Term {{ $t }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Graduation Date</label>
      <input type="date" name="graduation_date" class="form-control" value="{{ old('graduation_date', $s->graduation_date?->toDateString() ?? '') }}">
    </div>
    <div class="col-md-6">
      <label class="form-label">Transfer Date</label>
      <input type="date" name="transfer_date" class="form-control" value="{{ old('transfer_date', $s->transfer_date?->toDateString() ?? '') }}">
    </div>
    <div class="col-md-6">
      <label class="form-label">Transfer To School</label>
      <input type="text" name="transfer_to_school" class="form-control" value="{{ old('transfer_to_school', $s->transfer_to_school ?? '') }}">
    </div>
    <div class="col-md-12">
      <label class="form-label">Status Change Reason</label>
      <textarea name="status_change_reason" class="form-control" rows="2">{{ old('status_change_reason', $s->status_change_reason ?? '') }}</textarea>
    </div>
    <div class="col-md-6">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_readmission" value="1" id="is_readmission" @checked(old('is_readmission', $s->is_readmission ?? false))>
        <label class="form-check-label" for="is_readmission">Is Re-admission</label>
      </div>
    </div>
  </div>
  @else
  <hr class="my-4">
  <h6 class="text-uppercase text-muted mb-3">Status & Lifecycle</h6>
  <div class="row g-3">
    <input type="hidden" name="status" value="active">
    <div class="col-md-6">
      <label class="form-label">Enrolment date</label>
      <input type="date" name="admission_date" class="form-control" value="{{ old('admission_date', today()->toDateString()) }}">
      <small class="text-muted">Date the record was created / admitted.</small>
    </div>
    <div class="col-md-3">
      <label class="form-label">Joining year <span class="text-danger">*</span></label>
      @php
        $defaultJoinYear = (int) (get_current_academic_year() ?? date('Y'));
        $joinYears = range($defaultJoinYear - 1, $defaultJoinYear + 2);
      @endphp
      <select name="enrollment_year" class="form-select" required>
        @foreach($joinYears as $y)
          <option value="{{ $y }}" @selected((int) old('enrollment_year', $defaultJoinYear) === (int) $y)>{{ $y }}</option>
        @endforeach
      </select>
      <small class="text-muted">Academic year the child will start.</small>
    </div>
    <div class="col-md-3">
      <label class="form-label">Joining term <span class="text-danger">*</span></label>
      <select name="enrollment_term" class="form-select" required>
        @foreach([1, 2, 3] as $t)
          <option value="{{ $t }}" @selected((int) old('enrollment_term', get_current_term_number() ?? 1) === $t)>Term {{ $t }}</option>
        @endforeach
      </select>
      <small class="text-muted">Inactive on rosters until this term.</small>
    </div>
  </div>
  @endif

</div>

<div class="student-form-footer">
  <a href="{{ $mode==='edit' && $s ? route('students.show',$s->id) : route('students.index') }}" class="btn btn-outline-secondary">Cancel</a>
  @if($mode==='create')
    <button type="submit" name="save_add_another" value="1" class="btn btn-outline-primary">
      <i class="bi bi-plus-circle" aria-hidden="true"></i> Save &amp; add another
    </button>
  @endif
  <button type="submit" class="btn btn-primary" id="studentFormSubmit">
    <i class="bi bi-{{ $mode==='edit' ? 'save' : 'check-lg' }}" aria-hidden="true"></i>
    {{ $mode==='edit' ? 'Update student' : 'Submit admission' }}
  </button>
</div>

{{-- Family search modal --}}
<div class="modal fade" id="familySearchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Search student to link family</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="input-group mb-2">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" id="fs_query" class="form-control" placeholder="Type a name or admission #">
        </div>
        <div id="fs_results" class="list-group small"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(function () {
  const form = document.getElementById('studentAdmissionForm');
  if (!form) return;

  const serverErrors = @json($errors->keys());
  const banner = document.getElementById('studentFormErrorBanner');
  const list = document.getElementById('studentFormErrorList');

  function fieldByName(name) {
    const escaped = (window.CSS && CSS.escape) ? CSS.escape(name) : name.replace(/"/g, '\\"');
    return form.querySelector(`[name="${escaped}"]`);
  }

  function markInvalid(control, message) {
    if (!control) return;
    control.classList.add('is-invalid');
    control.setAttribute('aria-invalid', 'true');
    let feedback = control.parentElement?.querySelector('.invalid-feedback');
    if (!feedback && control.closest('.input-group')) {
      feedback = control.closest('.col-md-3, .col-md-4, .col-md-6, .col-md-8, .col-md-9, .col-md-12, .col-12')?.querySelector('.invalid-feedback');
    }
    if (!feedback) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      const host = control.closest('.input-group')?.parentElement || control.parentElement;
      host?.appendChild(feedback);
    }
    if (message) feedback.textContent = message;
  }

  function clearInvalid(control) {
    if (!control) return;
    control.classList.remove('is-invalid');
    control.removeAttribute('aria-invalid');
  }

  function showBanner(messages) {
    if (!banner || !list) return;
    list.innerHTML = '';
    (messages || []).forEach((msg) => {
      const li = document.createElement('li');
      li.textContent = msg;
      list.appendChild(li);
    });
    banner.classList.toggle('d-none', !(messages && messages.length));
  }

  function scrollToFirstInvalid() {
    const first = form.querySelector('.is-invalid, :invalid');
    if (!first) return;
    first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); }
  }

  // Apply server-side validation highlights
  serverErrors.forEach((name) => {
    const base = name.replace(/\.\d+$/, '');
    form.querySelectorAll(`[name="${base}"], [name="${base}[]"], [name="${name}"]`).forEach((el) => markInvalid(el));
  });
  if (serverErrors.length) {
    showBanner(@json($errors->all()));
    setTimeout(scrollToFirstInvalid, 80);
  }

  // Live feedback while typing / changing
  form.addEventListener('input', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLElement) || !('name' in el) || !el.name) return;
    if (el.checkValidity()) clearInvalid(el);
  });
  form.addEventListener('change', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLElement) || !('name' in el) || !el.name) return;
    if (el.checkValidity()) clearInvalid(el);
  });

  form.addEventListener('submit', (event) => {
    let valid = true;
    const messages = [];
    form.querySelectorAll('input, select, textarea').forEach((control) => {
      if (control.disabled || control.type === 'hidden' || control.type === 'submit' || control.type === 'button') return;
      clearInvalid(control);
      if (!control.checkValidity()) {
        valid = false;
        markInvalid(control, control.validationMessage || 'This field is required.');
        const label = form.querySelector(`label[for="${control.id}"]`) || control.closest('[class*="col-"]')?.querySelector('.form-label');
        messages.push((label?.textContent || control.name).replace('*', '').trim() + ': ' + (control.validationMessage || 'Invalid'));
      }
    });
    if (!valid) {
      event.preventDefault();
      showBanner(messages.slice(0, 12));
      scrollToFirstInvalid();
      return;
    }
    const btn = document.getElementById('studentFormSubmit');
    if (btn && !btn.dataset.loading) {
      btn.dataset.loading = '1';
      btn.setAttribute('aria-busy', 'true');
      btn.disabled = true;
      btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
    }
  });
})();

  // dependent streams
  (function(){
    const classroomSelect = document.querySelector('select[name="classroom_id"]');
    const streamSelect = document.querySelector('select[name="stream_id"]');

    const streamWrapper = document.getElementById('stream-field-wrapper');
    function loadStreams(classroomId, preselect = '{{ old('stream_id', $s->stream_id ?? '') }}') {
      streamSelect.innerHTML = '<option value="">Select Stream</option>';
      if (streamWrapper) streamWrapper.style.display = classroomId ? '' : 'none';
      if (!classroomId) return;
      fetch('{{ route('students.getStreams') }}', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}','Content-Type': 'application/json'},
        body: JSON.stringify({ classroom_id: classroomId })
      }).then(r=>r.json()).then(rows=>{
        const opts = ['<option value="">Select Stream</option>'];
        (rows || []).forEach(s=>{
          const sel = (String(s.id) === String(preselect)) ? 'selected' : '';
          opts.push(`<option value="${s.id}" ${sel}>${s.name}</option>`);
        });
        streamSelect.innerHTML = opts.join('');
        if (streamWrapper) streamWrapper.style.display = (rows && rows.length > 0) ? '' : 'none';
        updateRequirement();
      }).catch(()=>{});
    }
    classroomSelect?.addEventListener('change', e => loadStreams(e.target.value, ''));
    loadStreams(classroomSelect?.value || '', classroomSelect?.value ? '{{ old('stream_id', $s->stream_id ?? '') }}' : '');
  })();

  // family: clear
  document.getElementById('familyClear')?.addEventListener('click', ()=>{
    document.getElementById('family_id').value = '';
    document.getElementById('copy_family_from_student_id').value = '';
    const display = document.getElementById('family_link_display');
    if (display) display.value = '';
    const banner = document.getElementById('siblingLinkBanner');
    if (banner) {
      banner.classList.remove('is-visible');
      banner.textContent = '';
    }
  });

  // transport visibility + own-means trip toggle
  (function(){
    const yes = document.getElementById('needs_transport_yes');
    const no = document.getElementById('needs_transport_no');
    const fields = document.querySelectorAll('.transport-field');
    const morningPoint = document.getElementById('morning_drop_off_point_id');
    const eveningPoint = document.getElementById('evening_drop_off_point_id');
    const morningTrip = document.getElementById('morning_trip_id');
    const eveningTrip = document.getElementById('evening_trip_id');
    const amount = document.getElementById('transport_fee_amount');
    const ownMeansId = @json($ownMeansId ?? null);

    function transportOn() {
      return !!yes?.checked;
    }

    function syncOwnMeans(pointEl, tripEl) {
      if (!pointEl || !tripEl) return;
      const isOwn = ownMeansId && String(pointEl.value) === String(ownMeansId);
      tripEl.disabled = !transportOn() || isOwn;
      tripEl.required = transportOn() && !isOwn;
      if (isOwn) tripEl.value = '';
    }

    function syncFields() {
      const enabled = transportOn();
      fields.forEach(f => f.style.display = enabled ? '' : 'none');
      [morningPoint, eveningPoint, amount].forEach((el) => {
        if (el) el.required = enabled;
      });
      if (!enabled) {
        if (morningPoint) morningPoint.value = '';
        if (eveningPoint) eveningPoint.value = '';
        if (morningTrip) morningTrip.value = '';
        if (eveningTrip) eveningTrip.value = '';
        if (amount) amount.value = '';
      }
      syncOwnMeans(morningPoint, morningTrip);
      syncOwnMeans(eveningPoint, eveningTrip);
    }

    yes?.addEventListener('change', syncFields);
    no?.addEventListener('change', syncFields);
    morningPoint?.addEventListener('change', () => syncOwnMeans(morningPoint, morningTrip));
    eveningPoint?.addEventListener('change', () => syncOwnMeans(eveningPoint, eveningTrip));
    syncFields();
  })();

  // stream required if classroom has streams
  (function(){
    const classroomSelect = document.querySelector('select[name="classroom_id"]');
    const streamSelect = document.querySelector('select[name="stream_id"]');
    const hint = document.getElementById('stream-hint');
    window.updateRequirement = function updateRequirement() {
      if (!classroomSelect || !streamSelect) return;
      const opts = streamSelect.querySelectorAll('option');
      const hasStreams = opts.length > 1;
      if (hasStreams) {
        streamSelect.setAttribute('required', 'required');
        if (hint) hint.textContent = 'Stream is required for the selected classroom.';
      } else {
        streamSelect.removeAttribute('required');
        if (hint) hint.textContent = '';
      }
    };
    classroomSelect?.addEventListener('change', ()=> window.updateRequirement && window.updateRequirement());
  })();

  // family: search & select + parent autofill
  (function(){
    const q = document.getElementById('fs_query');
    const box = document.getElementById('fs_results');
    const banner = document.getElementById('siblingLinkBanner');

    function flashField(el) {
      if (!el) return;
      el.classList.add('student-form-field-flash');
      setTimeout(() => el.classList.remove('student-form-field-flash'), 1100);
    }

    let t=null;
    q?.addEventListener('input', ()=>{
      clearTimeout(t);
      t = setTimeout(async ()=>{
        const val = q.value.trim();
        if (!val) { box.innerHTML=''; return; }
        const res = await fetch(`{{ route('api.students.search') }}?q=`+encodeURIComponent(val));
        const rows = await res.json();
        box.innerHTML = '';
        rows.forEach(r=>{
          const a = document.createElement('a');
          a.href = '#';
          a.className = 'list-group-item list-group-item-action';
          const cls = r.classroom_name ? ` — ${r.classroom_name}` : '';
          a.textContent = `${r.admission_number} — ${r.full_name}${cls}`;
          a.addEventListener('click', (e)=>{
            e.preventDefault();
            document.getElementById('copy_family_from_student_id').value = r.id;
            const display = document.getElementById('family_link_display');
            if (display) display.value = `${r.admission_number} — ${r.full_name}${cls}`;

            fetch(`{{ route('api.students.family-link-preview', ['student' => '__ID__']) }}`.replace('__ID__', r.id), {
              headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(payload => {
              const data = payload?.data || payload;
              if (!data) return;

              const fam = document.getElementById('family_id');
              if (fam) fam.value = data.family_id || '';

              const p = data.parent || {};
              const setVal = (name, val) => {
                const el = document.querySelector(`[name="${name}"]`);
                if (!el) return;
                if (val === undefined || val === null || val === '') return;
                el.value = val;
                flashField(el);
              };
              setVal('marital_status', p.marital_status || '');
              setVal('father_first_name', p.father_first_name || p.father_name || '');
              setVal('father_middle_name', p.father_middle_name || '');
              setVal('father_last_name', p.father_last_name || '');
              setVal('father_email', p.father_email || '');
              setVal('father_id_number', p.father_id_number || '');
              setVal('father_id_type', p.father_id_type || '');
              setVal('father_country_of_residence', p.father_country_of_residence || '');
              setVal('mother_first_name', p.mother_first_name || p.mother_name || '');
              setVal('mother_middle_name', p.mother_middle_name || '');
              setVal('mother_last_name', p.mother_last_name || '');
              setVal('mother_email', p.mother_email || '');
              setVal('mother_id_number', p.mother_id_number || '');
              setVal('mother_id_type', p.mother_id_type || '');
              setVal('mother_country_of_residence', p.mother_country_of_residence || '');
              setVal('guardian_first_name', p.guardian_first_name || p.guardian_name || '');
              setVal('guardian_middle_name', p.guardian_middle_name || '');
              setVal('guardian_last_name', p.guardian_last_name || '');
              setVal('guardian_email', p.guardian_email || '');
              setVal('guardian_id_number', p.guardian_id_number || '');
              setVal('guardian_id_type', p.guardian_id_type || '');
              setVal('guardian_country_of_residence', p.guardian_country_of_residence || '');
              setVal('guardian_relationship', p.guardian_relationship || '');

              setVal('father_phone_country_code', p.father_phone_country_code || '+254');
              setVal('mother_phone_country_code', p.mother_phone_country_code || '+254');
              setVal('guardian_phone_country_code', p.guardian_phone_country_code || '+254');

              setVal('father_phone', p.father_phone_local || '');
              setVal('father_whatsapp', p.father_whatsapp_local || '');
              setVal('mother_phone', p.mother_phone_local || '');
              setVal('mother_whatsapp', p.mother_whatsapp_local || '');
              setVal('guardian_phone', p.guardian_phone_local || '');
              setVal('guardian_whatsapp', p.guardian_whatsapp_local || '');

              if (banner) {
                banner.textContent = `Linked to ${r.full_name}. Parent details were filled below — review them, then submit to keep both students in the same family.`;
                banner.classList.add('is-visible');
              }
            })
            .catch(() => {
              if (banner) {
                banner.textContent = `Sibling selected (${r.full_name}). Parent preview could not load — fill parent details manually before submit.`;
                banner.classList.add('is-visible');
              }
            });

            const modal = bootstrap.Modal.getInstance(document.getElementById('familySearchModal'));
            modal?.hide();
          });
          box.appendChild(a);
        });
      }, 300);
    });
  })();

@if($mode === 'create')
(function () {
  const wrap = document.getElementById('duplicate-confirm-wrap');
  const list = document.getElementById('duplicate-match-list');
  const message = document.getElementById('duplicate-confirm-message');
  if (!wrap || !list) return;

  const checkUrl = @json(route('students.duplicate-check'));
  const form = document.getElementById('studentAdmissionForm');
  let timer = null;

  const field = (name) => form?.querySelector(`[name="${name}"]`);

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
  }

  function renderMatches(matches) {
    if (!matches.length) {
      list.innerHTML = '';
      wrap.classList.add('d-none');
      return;
    }
    wrap.classList.remove('d-none');
    list.innerHTML = '<ul class="list-unstyled mb-0">' + matches.map((match) => {
      const extra = match.admission_number
        ? ` (${escapeHtml(match.admission_number)})`
        : (match.application_no ? ` (${escapeHtml(match.application_no)})` : '');
      const badgeClass = match.confidence === 'high' ? 'bg-danger' : 'bg-warning text-dark';
      const open = match.url
        ? `<a href="${escapeHtml(match.url)}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">Open</a>`
        : '';
      return `<li class="d-flex flex-wrap align-items-start justify-content-between gap-2 py-2 border-bottom">
        <div>
          <div class="fw-semibold">${escapeHtml(match.full_name)}${extra}</div>
          <div class="small text-muted">${escapeHtml(match.source_label || '')}${match.status ? ' · ' + escapeHtml(match.status) : ''}${match.classroom ? ' · ' + escapeHtml(match.classroom) : ''}</div>
          <div class="small"><span class="badge ${badgeClass}">${escapeHtml(match.reason_label || '')}</span></div>
        </div>
        ${open}
      </li>`;
    }).join('') + '</ul>';
  }

  function runCheck() {
    const first = (field('first_name')?.value || '').trim();
    const last = (field('last_name')?.value || '').trim();
    const dob = (field('dob')?.value || '').trim();
    const nemis = (field('nemis_number')?.value || '').trim();
    const knec = (field('knec_assessment_number')?.value || '').trim();
    if ((!first || !last || !dob) && !nemis && !knec) {
      if (!@json(!empty(session('duplicate_matches')))) {
        renderMatches([]);
      }
      return;
    }
    const params = new URLSearchParams({
      first_name: first,
      middle_name: field('middle_name')?.value || '',
      last_name: last,
      dob,
      gender: field('gender')?.value || '',
      nemis_number: nemis,
      knec_assessment_number: knec,
      admission_number: field('admission_number')?.value || '',
    });
    fetch(checkUrl + '?' + params.toString(), {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.message) message.textContent = data.message;
        renderMatches(data.matches || []);
      })
      .catch(() => {});
  }

  ['first_name', 'middle_name', 'last_name', 'dob', 'gender', 'nemis_number', 'knec_assessment_number', 'admission_number']
    .forEach((name) => {
      const el = field(name);
      if (!el) return;
      el.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(runCheck, 450);
      });
      el.addEventListener('change', () => {
        clearTimeout(timer);
        timer = setTimeout(runCheck, 150);
      });
    });
})();
@endif
</script>
@endpush
