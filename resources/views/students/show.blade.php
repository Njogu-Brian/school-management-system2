@extends('layouts.app')

@push('styles')
    @include('settings.partials.styles')
@endpush

@section('content')
<div class="settings-page">
  <div class="settings-shell">
    @include('students.partials.breadcrumbs', ['trail' => ['Details' => null]])

    <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
      <div>
        <div class="crumb">Students</div>
        <h1 class="mb-1">{{ $student->full_name }}</h1>
        <p class="text-muted mb-0">Admission #{{ $student->admission_number }}</p>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a href="{{ url()->previous() ?: route('students.index') }}" class="btn btn-ghost-strong"><i class="bi bi-arrow-left"></i> Back</a>
        @php
          $user = auth()->user();
          $showBalanceTransfer = false;
          if ($student->archive && $user) {
            // Avoid hiding the button due to role-name mismatches; route middleware will still enforce access.
            if (!method_exists($user, 'hasRole')) {
              $showBalanceTransfer = true;
            } else {
              $showBalanceTransfer = !$user->hasRole('Student') && !$user->hasRole('Parent');
            }
          }
        @endphp
        @if($showBalanceTransfer && can_edit_student_records())
          <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#siblingBalanceTransferModal">
            <i class="bi bi-arrow-left-right"></i> Transfer fee balance
          </button>
        @endif
        @if(!$student->is_alumni && $student->classroom_id && can_edit_student_records())
          <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#demoteStudentModal">
            <i class="bi bi-arrow-down-circle"></i> Demote
          </button>
        @endif
        @if(can_edit_student_records())
        <a href="{{ route('students.edit', $student->id) }}" class="btn btn-settings-primary"><i class="bi bi-pencil-square"></i> Edit</a>
        @endif
      </div>
    </div>

    @include('students.partials.alerts')

    <div class="settings-card mb-3">
      <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="d-flex align-items-center gap-3 flex-grow-1">
          <div class="avatar-120 flex-shrink-0 overflow-hidden rounded-circle">
            <img
              src="{{ $student->photo_url }}"
              alt="{{ $student->full_name }}"
              class="avatar-120"
              onerror="this.onerror=null;this.src='{{ asset('images/avatar-student.png') }}'">
          </div>
          <div class="d-flex flex-column gap-1">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge bg-light text-dark fw-semibold px-3 py-2">Admission #{{ $student->admission_number }}</span>
              <span class="pill-badge pill-{{ $student->archive ? 'danger' : 'success' }}">
                <i class="bi {{ $student->archive ? 'bi-archive' : 'bi-check2-circle' }} me-1"></i>{{ $student->archive ? 'Archived' : 'Active' }}
              </span>
              @if($student->status)
                <span class="pill-badge pill-{{ $student->archive ? 'danger' : 'info' }} text-capitalize">{{ $student->archive ? 'Inactive' : $student->status }}</span>
              @endif
            </div>
            <h2 class="mb-0">{{ $student->full_name }}</h2>
            <div class="text-muted d-flex gap-3 flex-wrap">
              <span><i class="bi bi-mortarboard me-1"></i>{{ $student->classroom->name ?? '—' }}</span>
              <span><i class="bi bi-diagram-3 me-1"></i>{{ $student->stream->name ?? '—' }}</span>
              <span><i class="bi bi-calendar-event me-1"></i>{{ $student->admission_date ? \Carbon\Carbon::parse($student->admission_date)->format('M d, Y') : 'Admission date —' }}</span>
            </div>
          </div>
        </div>
        <div class="d-flex flex-column gap-2">
          <div class="mini-stat">
            <i class="bi bi-people-fill text-primary"></i>
            <div>
              <div class="small text-muted">Category</div>
              <div class="fw-semibold">{{ $student->category->name ?? '—' }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-lg-4">
        <div class="settings-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Documents</span>
            <div class="d-flex gap-2">
              <a class="btn btn-sm btn-ghost-strong" href="{{ route('documents.index', ['documentable_type' => 'App\\Models\\Student', 'documentable_id' => $student->id]) }}"><i class="bi bi-folder"></i> All Documents</a>
              @if(can_edit_student_records())
              <a class="btn btn-sm btn-ghost-strong" href="{{ route('students.edit', $student->id) }}"><i class="bi bi-upload"></i> Manage</a>
              @endif
            </div>
          </div>
          <div class="card-body small vstack gap-2">
            <div class="fw-semibold text-muted mb-2">Student Documents</div>
            @php
              $passportDocs = $student->documents()->where(function($q) {
                $q->where('category', 'student_profile_photo')
                  ->orWhere('document_type', 'photo');
              })->latest()->take(3)->get();
              $birthCertDocs = $student->documents()->where(function($q) {
                $q->where('category', 'student_birth_certificate')
                  ->orWhere('document_type', 'birth_certificate');
              })->latest()->take(3)->get();
            @endphp
            <div class="d-flex justify-content-between align-items-start">
              <span class="fw-semibold">Passport Photo</span>
              <div class="text-end">
                @if($passportDocs->isNotEmpty())
                  @foreach($passportDocs as $doc)
                    <div><a target="_blank" href="{{ $doc->file_url }}">{{ $doc->title }}</a> <small class="text-muted">({{ $doc->created_at->format('M d, Y') }})</small></div>
                  @endforeach
                @elseif($student->photo_path)
                  <a target="_blank" href="{{ storage_public_url($student->photo_path) ?? asset('storage/'.$student->photo_path) }}">Legacy Photo</a>
                @else
                  <span>—</span>
                @endif
              </div>
            </div>
            <div class="d-flex justify-content-between align-items-start">
              <span class="fw-semibold">Birth Certificate</span>
              <div class="text-end">
                @if($birthCertDocs->isNotEmpty())
                  @foreach($birthCertDocs as $doc)
                    <div><a target="_blank" href="{{ $doc->file_url }}">{{ $doc->title }}</a> <small class="text-muted">({{ $doc->created_at->format('M d, Y') }})</small></div>
                  @endforeach
                @elseif($student->birth_certificate_path)
                  @php $birthCertUrl = storage_private_url($student->birth_certificate_path); @endphp
                  @if($birthCertUrl)
                    <a target="_blank" href="{{ $birthCertUrl }}">Legacy Certificate</a>
                  @else
                    <a target="_blank" href="{{ asset('storage/'.$student->birth_certificate_path) }}">Legacy Certificate</a>
                  @endif
                @else
                  <span>—</span>
                @endif
              </div>
            </div>
            @if($student->parent)
              @php
                $parent = $student->parent;
                $fatherIdDocs = $parent->documents()->where(function($q) {
                  $q->where('category', 'parent_id_card')
                    ->orWhere('document_type', 'id_card');
                })->where(function($q) {
                  $q->where('title', 'like', '%father%')
                    ->orWhere('title', 'like', '%Father%');
                })->latest()->take(3)->get();
                $motherIdDocs = $parent->documents()->where(function($q) {
                  $q->where('category', 'parent_id_card')
                    ->orWhere('document_type', 'id_card');
                })->where(function($q) {
                  $q->where('title', 'like', '%mother%')
                    ->orWhere('title', 'like', '%Mother%');
                })->latest()->take(3)->get();
              @endphp
              <div class="fw-semibold text-muted mb-2 mt-3">Parent Documents</div>
              <div class="d-flex justify-content-between align-items-start">
                <span class="fw-semibold">Father ID Document</span>
                <div class="text-end">
                  @if($fatherIdDocs->isNotEmpty())
                    @foreach($fatherIdDocs as $doc)
                      <div><a target="_blank" href="{{ $doc->file_url }}">{{ $doc->title }}</a> <small class="text-muted">({{ $doc->created_at->format('M d, Y') }})</small></div>
                    @endforeach
                  @elseif($parent->father_id_document)
                    @php $fatherIdUrl = storage_private_url($parent->father_id_document); @endphp
                    @if($fatherIdUrl)
                      <a target="_blank" href="{{ $fatherIdUrl }}">Legacy Document</a>
                    @else
                      <a target="_blank" href="{{ asset('storage/'.$parent->father_id_document) }}">Legacy Document</a>
                    @endif
                  @else
                    <span>—</span>
                  @endif
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-start">
                <span class="fw-semibold">Mother ID Document</span>
                <div class="text-end">
                  @if($motherIdDocs->isNotEmpty())
                    @foreach($motherIdDocs as $doc)
                      <div><a target="_blank" href="{{ $doc->file_url }}">{{ $doc->title }}</a> <small class="text-muted">({{ $doc->created_at->format('M d, Y') }})</small></div>
                    @endforeach
                  @elseif($parent->mother_id_document)
                    @php $motherIdUrl = storage_private_url($parent->mother_id_document); @endphp
                    @if($motherIdUrl)
                      <a target="_blank" href="{{ $motherIdUrl }}">Legacy Document</a>
                    @else
                      <a target="_blank" href="{{ asset('storage/'.$parent->mother_id_document) }}">Legacy Document</a>
                    @endif
                  @else
                    <span>—</span>
                  @endif
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="settings-card mb-3">
          <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-bold">Student Information</span>
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-light text-dark">ID {{ $student->id }}</span>
              @if(!$student->archive && !($student->is_alumni ?? false))
                @php $profileLink = get_or_create_profile_update_link_for_student($student); @endphp
                @if($profileLink)
                  <span class="badge bg-light text-dark">Profile Update Link</span>
                  @php $profileUrl = url()->route('family-update.form', ['token' => $profileLink->token]); @endphp
                  <a href="{{ $profileUrl }}" target="_blank" class="btn btn-sm btn-ghost-strong">Open Link</a>
                  <button type="button" class="btn btn-sm btn-ghost-strong" onclick="navigator.clipboard.writeText('{{ $profileUrl }}'); this.innerText='Copied!'; setTimeout(()=>this.innerText='Copy Link',1500);">Copy Link</button>
                @endif
              @endif
            </div>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6"><div class="text-muted small">Admission No.</div><div class="fw-semibold">{{ $student->admission_number }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Gender</div><div class="fw-semibold">{{ $student->gender ? ucfirst($student->gender) : '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Date of Birth</div><div class="fw-semibold">{{ $student->dob ? ($student->dob instanceof \Carbon\Carbon ? $student->dob->toFormattedDateString() : \Carbon\Carbon::parse($student->dob)->toFormattedDateString()) : '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Admission Date</div><div class="fw-semibold">{{ $student->admission_date ? \Carbon\Carbon::parse($student->admission_date)->format('M d, Y') : '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Joining year / term</div><div class="fw-semibold">{{ $student->enrollment_year ? $student->enrollment_year.' · Term '.($student->enrollment_term ?? '—') : '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Class</div><div class="fw-semibold">{{ $student->classroom->name ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Stream</div><div class="fw-semibold">{{ $student->stream->name ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Category</div><div class="fw-semibold">{{ $student->category->name ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Status</div><div class="fw-semibold"><span class="pill-badge pill-{{ $student->archive ? 'danger' : ($student->status === 'active' ? 'success' : 'secondary') }}">{{ $student->archive ? 'Inactive' : ucfirst($student->status ?? '—') }}</span></div></div>
              <div class="col-md-6"><div class="text-muted small">NEMIS</div><div class="fw-semibold">{{ $student->nemis_number ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">KNEC Assessment / KCPE Index</div><div class="fw-semibold">{{ $student->knec_assessment_number ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">KCPE / KJSEA Year</div><div class="fw-semibold">{{ $student->kcpe_kjsea_year ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Nationality</div><div class="fw-semibold">{{ $student->nationality ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">County of Birth</div><div class="fw-semibold">{{ $student->county_of_birth ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Sub-County of Birth</div><div class="fw-semibold">{{ $student->sub_county_of_birth ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Location of Birth</div><div class="fw-semibold">{{ $student->location_of_birth ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Birth Certificate Entry No.</div><div class="fw-semibold">{{ $student->birth_certificate_entry_no ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Religion</div><div class="fw-semibold">{{ $student->religion ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Medical Condition</div><div class="fw-semibold">{{ $student->medical_condition ?? '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Orphan Status</div><div class="fw-semibold">{{ $student->orphan_status ? (config('kemis.orphan_statuses')[$student->orphan_status] ?? ucfirst($student->orphan_status)) : '—' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">SNE / Disability</div><div class="fw-semibold">{{ $student->has_special_needs ? 'Yes' : 'No' }}{{ $student->disability_type ? ' — '.$student->disability_type : '' }}</div></div>
              <div class="col-md-6"><div class="text-muted small">Learner Interests</div><div class="fw-semibold">{{ is_array($student->learner_interests) && count($student->learner_interests) ? implode(', ', $student->learner_interests) : '—' }}</div></div>
              @if($student->allergies)
              <div class="col-md-6"><div class="text-muted small">Allergies</div><div class="fw-semibold">{{ $student->allergies }}</div></div>
              @endif
            </div>
          </div>
        </div>

        <div class="settings-card mb-3">
          <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-bold">Parent / Guardian</span>
            @if(!$student->parent)
              <span class="badge bg-warning text-dark">Missing</span>
            @endif
          </div>
          <div class="card-body">
            @if($student->parent)
              @php $p = $student->parent; @endphp
              <div class="row g-3">
                {{-- Marital Status at top --}}
                <div class="col-12 mb-2">
                  <div class="text-muted small">Marital Status</div>
                  <div class="fw-semibold text-capitalize">{{ $p->marital_status ? str_replace('_',' ', $p->marital_status) : '—' }}</div>
                </div>
                {{-- Father Section --}}
                <div class="col-12"><h6 class="fw-bold text-uppercase text-muted small mb-2">Father</h6></div>
                <div class="col-md-6"><div class="text-muted small">Name</div><div class="fw-semibold">{{ $p->father_name ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Type of ID</div><div class="fw-semibold">{{ $p->father_id_type ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">ID Number</div><div class="fw-semibold">{{ $p->father_id_number ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Country of Residence</div><div class="fw-semibold">{{ $p->father_country_of_residence ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Phone</div><div class="fw-semibold">{{ $p->father_phone ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">WhatsApp</div><div class="fw-semibold">{{ $p->father_whatsapp ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Email</div><div class="fw-semibold">{{ $p->father_email ?? '—' }}</div></div>

                {{-- Mother Section --}}
                <div class="col-12 mt-3"><h6 class="fw-bold text-uppercase text-muted small mb-2">Mother</h6></div>
                <div class="col-md-6"><div class="text-muted small">Name</div><div class="fw-semibold">{{ $p->mother_name ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Type of ID</div><div class="fw-semibold">{{ $p->mother_id_type ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">ID Number</div><div class="fw-semibold">{{ $p->mother_id_number ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Country of Residence</div><div class="fw-semibold">{{ $p->mother_country_of_residence ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Phone</div><div class="fw-semibold">{{ $p->mother_phone ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">WhatsApp</div><div class="fw-semibold">{{ $p->mother_whatsapp ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Email</div><div class="fw-semibold">{{ $p->mother_email ?? '—' }}</div></div>

                {{-- Guardian Section --}}
                @if($p->guardian_name)
                <div class="col-12 mt-3"><h6 class="fw-bold text-uppercase text-muted small mb-2">Guardian</h6></div>
                <div class="col-md-6"><div class="text-muted small">Name</div><div class="fw-semibold">{{ $p->guardian_name ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Relationship</div><div class="fw-semibold">{{ $p->guardian_relationship ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Type of ID</div><div class="fw-semibold">{{ $p->guardian_id_type ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">ID Number</div><div class="fw-semibold">{{ $p->guardian_id_number ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Country of Residence</div><div class="fw-semibold">{{ $p->guardian_country_of_residence ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Phone</div><div class="fw-semibold">{{ $p->guardian_phone ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">WhatsApp</div><div class="fw-semibold">{{ $p->guardian_whatsapp ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Email</div><div class="fw-semibold">{{ $p->guardian_email ?? '—' }}</div></div>
                @endif
              </div>
            @else
              <div class="text-muted">No parent/guardian information available.</div>
            @endif
          </div>
        </div>

        <div class="settings-card mb-3">
          <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-bold">Siblings</span>
            @if(($siblings ?? collect())->isNotEmpty())
              <span class="badge bg-light text-dark">{{ $siblings->count() }}</span>
            @endif
          </div>
          <div class="card-body">
            @if(($siblings ?? collect())->isEmpty())
              <div class="text-muted">No siblings are linked to this student.</div>
            @else
              <div class="list-group list-group-flush">
                @foreach($siblings as $sibling)
                  <a href="{{ route('students.show', $sibling->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0">
                    <div>
                      <div class="fw-semibold">{{ $sibling->full_name }}</div>
                      <div class="text-muted small">
                        {{ $sibling->admission_number }}
                        @if($sibling->classroom)
                          · {{ $sibling->classroom->name }}{{ $sibling->stream?->name ? ' · '.$sibling->stream->name : '' }}
                        @endif
                      </div>
                    </div>
                    <i class="bi bi-chevron-right text-muted"></i>
                  </a>
                @endforeach
              </div>
            @endif
          </div>
        </div>

        @php
          $canManageParentCreds = auth()->user() && auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'Secretary']);
          $parentAccounts = $parentCredentials['accounts'] ?? [];
        @endphp
        @if($canManageParentCreds)
        <div class="settings-card mb-3">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="fw-bold">Parent App Login</span>
            <span class="badge bg-light text-dark">Users app / portal</span>
          </div>
          <div class="card-body">
            <p class="text-muted small mb-3">
              Reset or share the parent login password. Device PIN stays on their phone (Settings) and cannot be reset from the server.
            </p>
            @if(empty($parentAccounts))
              <div class="text-muted">
                No linked parent login yet. Parents create one via claim/OTP, or enrollments may create an account without sharing the password.
              </div>
            @else
              <div class="vstack gap-3">
                @foreach($parentAccounts as $account)
                  <div class="border rounded p-3">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                      <div>
                        <div class="fw-semibold">{{ $account['name'] ?? '—' }}</div>
                        <div class="small text-muted">
                          {{ $account['login'] ?? 'No email' }}
                          @if(!empty($account['phone'])) · {{ $account['phone'] }}@endif
                          @if(!empty($account['must_change_password']))
                            <span class="badge bg-warning text-dark ms-1">Must change password</span>
                          @endif
                        </div>
                      </div>
                      <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#resetParentPasswordModal{{ $account['user_id'] }}">
                          <i class="bi bi-key"></i> Reset &amp; share
                        </button>
                        <form action="{{ route('students.parent-credentials.require-password-change', $student->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Ask {{ addslashes($account['name'] ?? 'this parent') }} to change password on next sign-in? Current password still works until then.');">
                          @csrf
                          <input type="hidden" name="user_id" value="{{ $account['user_id'] }}">
                          <button type="submit" class="btn btn-sm btn-ghost-strong">Require change on next sign-in</button>
                        </form>
                      </div>
                    </div>
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        </div>
        @endif
      </div>
    </div>

    @if($student->archived_reason || $student->archived_notes)
    <div class="settings-card mb-3">
      <div class="card-header">
        <span class="fw-bold">Archive Details</span>
      </div>
      <div class="card-body">
        <div class="row g-3 align-items-center">
          <div class="col-md-4">
            <div class="text-muted small">Reason</div>
            <div class="fw-semibold">{{ $student->archived_reason ?? '—' }}</div>
          </div>
          <div class="col-md-4">
            <div class="text-muted small">Archived At</div>
            <div class="fw-semibold">{{ $student->archived_at ? $student->archived_at->format('Y-m-d H:i') : '—' }}</div>
          </div>
          <div class="col-md-4">
            <div class="text-muted small">Archived By</div>
            <div class="fw-semibold">{{ optional($student->archived_by ? \App\Models\User::find($student->archived_by) : null)->name ?? '—' }}</div>
          </div>
          <div class="col-12">
            <div class="text-muted small">Details</div>
            <div class="fw-semibold">{{ $student->archived_notes ?? '—' }}</div>
          </div>
        </div>
      </div>
    </div>
    @endif

    @if(isset($archiveAudits) && $archiveAudits->isNotEmpty())
    <div class="settings-card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">Archive &amp; Restore History</span>
        <span class="pill-badge pill-secondary">{{ $archiveAudits->count() }} event(s)</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-modern align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Action</th>
                <th>Reason</th>
                <th>Notes</th>
                <th>By</th>
              </tr>
            </thead>
            <tbody>
              @foreach($archiveAudits as $audit)
              <tr>
                <td>{{ $audit->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                <td>
                  <span class="pill-badge pill-{{ $audit->action === 'restore' ? 'success' : 'danger' }} pill-sm text-capitalize">
                    {{ $audit->action }}
                  </span>
                </td>
                <td>{{ $audit->reason ?? '—' }}</td>
                <td>{{ $audit->notes ?? '—' }}</td>
                <td>{{ $audit->actor->name ?? '—' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
    @endif

    <div class="row g-3 mt-2">
      <div class="col-12">
        <div class="settings-card mb-4">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
              <div>
                <h5 class="mb-1">Records & History</h5>
                <p class="text-muted mb-0">Recent items with quick access to full lists.</p>
              </div>
            </div>
            <ul class="nav settings-tabs mb-3" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#medical" type="button">Medical Records</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#disciplinary" type="button">Disciplinary</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#activities" type="button">Activities</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#academic" type="button">Academic History</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#finance" type="button">Financial</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#communications" type="button">
                  Communications
                  @if(($communicationUpcoming['fee_reminders'] ?? collect())->isNotEmpty() || ($communicationUpcoming['scheduled_fee_communications'] ?? collect())->isNotEmpty())
                    <span class="badge bg-warning text-dark ms-1">{{ ($communicationUpcoming['fee_reminders'] ?? collect())->count() + ($communicationUpcoming['scheduled_fee_communications'] ?? collect())->count() }}</span>
                  @endif
                </button>
              </li>
            </ul>
            <div class="tab-content">
          <div class="tab-pane fade show active" id="medical" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="mb-0">Medical & Emergency Information</h6>
              <a href="{{ route('students.medical-records.index', $student) }}" class="btn btn-sm btn-ghost-strong">View All Records <i class="bi bi-arrow-right"></i></a>
            </div>
            
            {{-- Medical Information --}}
            <div class="mb-4">
              <h6 class="fw-semibold mb-3">Medical Information</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <div class="text-muted small">Has Allergies</div>
                  <div class="fw-semibold">{{ $student->has_allergies ? 'Yes' : ($student->has_allergies === false ? 'No' : '—') }}</div>
                </div>
                @if($student->allergies_notes)
                <div class="col-md-6">
                  <div class="text-muted small">Allergies Details</div>
                  <div class="fw-semibold">{{ $student->allergies_notes }}</div>
                </div>
                @endif
                @if($student->allergies)
                <div class="col-md-6">
                  <div class="text-muted small">Allergies</div>
                  <div class="fw-semibold">{{ $student->allergies }}</div>
                </div>
                @endif
                <div class="col-md-6">
                  <div class="text-muted small">Fully Immunized</div>
                  <div class="fw-semibold">{{ $student->is_fully_immunized ? 'Yes' : ($student->is_fully_immunized === false ? 'No' : '—') }}</div>
                </div>
                @if($student->preferred_hospital)
                <div class="col-md-6">
                  <div class="text-muted small">Preferred Hospital</div>
                  <div class="fw-semibold">{{ $student->preferred_hospital }}</div>
                </div>
                @endif
                @if($student->residential_area)
                <div class="col-md-6">
                  <div class="text-muted small">Residential Area</div>
                  <div class="fw-semibold">{{ $student->residential_area }}</div>
                </div>
                @endif
              </div>
            </div>

            {{-- Emergency Contact --}}
            <div class="mb-4">
              <h6 class="fw-semibold mb-3">Emergency Contact</h6>
              <div class="row g-3">
                @if($student->emergency_contact_name)
                <div class="col-md-6">
                  <div class="text-muted small">Emergency Contact Name</div>
                  <div class="fw-semibold">{{ $student->emergency_contact_name }}</div>
                </div>
                @endif
                @if($student->emergency_contact_phone)
                <div class="col-md-6">
                  <div class="text-muted small">Emergency Contact Phone</div>
                  <div class="fw-semibold">{{ $student->emergency_contact_phone }}</div>
                </div>
                @endif
              </div>
            </div>

            {{-- Medical Records List --}}
            <div>
              <h6 class="fw-semibold mb-3">Recent Medical Records</h6>
              @php $medicalRecords = $student->medicalRecords()->latest('record_date')->limit(5)->get(); @endphp
              @if($medicalRecords->count() > 0)
                <div class="list-group">
                  @foreach($medicalRecords as $record)
                    <div class="list-group-item">
                      <div class="d-flex justify-content-between align-items-start">
                        <div>
                          <h6 class="mb-1">{{ $record->title }}</h6>
                          <p class="mb-1 text-muted small">{{ $record->record_date->format('M d, Y') }} · <span class="pill-badge pill-info">{{ ucfirst($record->record_type) }}</span></p>
                        </div>
                        <a href="{{ route('students.medical-records.show', [$student, $record]) }}" class="btn btn-sm btn-ghost-strong">View</a>
                      </div>
                    </div>
                  @endforeach
                </div>
              @else
                <p class="text-muted mb-0">No medical records yet.@if(can_edit_student_records()) <a href="{{ route('students.medical-records.create', $student) }}">Add one</a>@endif</p>
              @endif
            </div>
          </div>

          <div class="tab-pane fade" id="disciplinary" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="mb-0">Disciplinary Records</h6>
              <a href="{{ route('students.disciplinary-records.index', $student) }}" class="btn btn-sm btn-ghost-strong">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            @php $disciplinaryRecords = $student->disciplinaryRecords()->latest('incident_date')->limit(5)->get(); @endphp
            @if($disciplinaryRecords->count() > 0)
              <div class="list-group">
                @foreach($disciplinaryRecords as $record)
                  <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start">
                      <div>
                        <h6 class="mb-1">{{ $record->incident_type }}</h6>
                        <p class="mb-1 text-muted small">{{ $record->incident_date->format('M d, Y') }} · <span class="pill-badge pill-{{ $record->severity === 'major' || $record->severity === 'severe' ? 'danger' : 'warning' }}">{{ ucfirst($record->severity) }}</span></p>
                      </div>
                      <a href="{{ route('students.disciplinary-records.show', [$student, $record]) }}" class="btn btn-sm btn-ghost-strong">View</a>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-muted mb-0">No disciplinary records yet.@if(can_edit_student_records()) <a href="{{ route('students.disciplinary-records.create', $student) }}">Add one</a>@endif</p>
            @endif
          </div>

          <div class="tab-pane fade" id="activities" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="mb-0">Extracurricular Activities</h6>
              <a href="{{ route('students.activities.index', $student) }}" class="btn btn-sm btn-ghost-strong">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            @php $activities = $student->extracurricularActivities()->latest('start_date')->limit(5)->get(); @endphp
            @if($activities->count() > 0)
              <div class="list-group">
                @foreach($activities as $activity)
                  <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start">
                      <div>
                        <h6 class="mb-1">{{ $activity->activity_name }}</h6>
                        <p class="mb-1 text-muted small">{{ ucfirst(str_replace('_', ' ', $activity->activity_type)) }} @if($activity->position_role) · {{ $activity->position_role }} @endif</p>
                      </div>
                      <a href="{{ route('students.activities.show', [$student, $activity]) }}" class="btn btn-sm btn-ghost-strong">View</a>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-muted mb-0">No activities yet.@if(can_edit_student_records()) <a href="{{ route('students.activities.create', $student) }}">Add one</a>@endif</p>
            @endif
          </div>

          <div class="tab-pane fade" id="academic" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="mb-0">Academic History</h6>
              <a href="{{ route('students.academic-history.index', $student) }}" class="btn btn-sm btn-ghost-strong">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            @php $academicHistory = $student->academicHistory()->latest('enrollment_date')->limit(5)->get(); @endphp
            @if($academicHistory->count() > 0)
              <div class="list-group">
                @foreach($academicHistory as $entry)
                  <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start">
                      <div>
                        <h6 class="mb-1">{{ $entry->classroom->name ?? '—' }} @if($entry->stream) - {{ $entry->stream->name }} @endif</h6>
                        <p class="mb-1 text-muted small">{{ $entry->enrollment_date->format('M Y') }} @if($entry->is_current) · <span class="pill-badge pill-success">Current</span> @endif</p>
                      </div>
                      <a href="{{ route('students.academic-history.show', [$student, $entry]) }}" class="btn btn-sm btn-ghost-strong">View</a>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-muted mb-0">No academic history yet.@if(can_edit_student_records()) <a href="{{ route('students.academic-history.create', $student) }}">Add one</a>@endif</p>
            @endif
          </div>
            <div class="tab-pane fade" id="finance" role="tabpanel">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Financial Information</h6>
                <div class="d-flex gap-2 flex-wrap">
                  @php
                    $familyPaymentLink = null;
                    if ($student->family_id) {
                        try {
                            $familyPaymentLink = ensure_family_payment_link($student->family_id);
                        } catch (\Throwable $e) {
                            $familyPaymentLink = null;
                        }
                    }
                    $paymentLinkUrl = $familyPaymentLink
                        ? url('/pay/' . ($familyPaymentLink->hashed_id ?? $familyPaymentLink->token))
                        : null;
                  @endphp
                  @if($paymentLinkUrl)
                    <button type="button"
                            class="btn btn-sm btn-success"
                            onclick="navigator.clipboard.writeText(@json($paymentLinkUrl)); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy payment link', 1500);">
                      <i class="bi bi-share"></i> Copy payment link
                    </button>
                  @endif
                  <a href="{{ route('finance.accountant-dashboard.student-history', $student) }}" class="btn btn-sm btn-ghost-strong">Payment Plan History <i class="bi bi-calendar-check"></i></a>
                  <a href="{{ route('finance.student-statements.show', $student) }}" class="btn btn-sm btn-ghost-strong">View Student Statement <i class="bi bi-arrow-right"></i></a>
                  @if($student->family_id)
                    <a href="{{ route('finance.student-statements.family.show', $student->family_id) }}" class="btn btn-sm btn-ghost-strong">View Family Statement <i class="bi bi-people"></i></a>
                  @endif
                </div>
              </div>
              
              @php
                $totalOutstanding = $student->getTotalOutstandingBalance();
                $invoiceBalance = $student->getInvoiceBalance();
                $balanceBroughtForward = $student->getBalanceBroughtForward();
                $recentInvoices = \App\Models\Invoice::where('student_id', $student->id)->latest()->limit(5)->get();
                $recentPayments = \App\Models\Payment::where('student_id', $student->id)->latest()->limit(5)->get();
              @endphp
              
              <div class="row g-3 mb-4">
                <div class="col-md-4">
                  <div class="settings-card">
                    <div class="card-body">
                      <div class="text-muted small">Total Outstanding</div>
                      <div class="fw-bold fs-4">{{ number_format($totalOutstanding, 2) }} Ksh</div>
                    </div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="settings-card">
                    <div class="card-body">
                      <div class="text-muted small">Invoice Balance</div>
                      <div class="fw-bold fs-4">{{ number_format($invoiceBalance, 2) }} Ksh</div>
                    </div>
                  </div>
                </div>
                @if($balanceBroughtForward > 0)
                <div class="col-md-4">
                  <div class="settings-card">
                    <div class="card-body">
                      <div class="text-muted small">Balance Brought Forward</div>
                      <div class="fw-bold fs-4">{{ number_format($balanceBroughtForward, 2) }} Ksh</div>
                    </div>
                  </div>
                </div>
                @endif
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <h6 class="fw-semibold mb-3">Recent Invoices</h6>
                  @if($recentInvoices->count() > 0)
                    <div class="list-group">
                      @foreach($recentInvoices as $invoice)
                        <div class="list-group-item">
                          <div class="d-flex justify-content-between align-items-start">
                            <div>
                              <h6 class="mb-1">{{ $invoice->invoice_number }}</h6>
                              <p class="mb-1 text-muted small">{{ $invoice->created_at->format('M d, Y') }} · <span class="pill-badge pill-{{ $invoice->status === 'paid' ? 'success' : ($invoice->status === 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($invoice->status) }}</span></p>
                              <p class="mb-0 small">Total: {{ number_format($invoice->total, 2) }} Ksh · Balance: {{ number_format($invoice->balance, 2) }} Ksh</p>
                            </div>
                            <a href="{{ route('finance.invoices.show', $invoice->id) }}" class="btn btn-sm btn-ghost-strong">View</a>
                          </div>
                        </div>
                      @endforeach
                    </div>
                  @else
                    <p class="text-muted mb-0">No invoices yet.</p>
                  @endif
                </div>
                <div class="col-md-6">
                  <h6 class="fw-semibold mb-3">Recent Payments</h6>
                  @if($recentPayments->count() > 0)
                    <div class="list-group">
                      @foreach($recentPayments as $payment)
                        <div class="list-group-item">
                          <div class="d-flex justify-content-between align-items-start">
                            <div>
                              <h6 class="mb-1">{{ $payment->receipt_number ?? 'Payment #'.$payment->id }}</h6>
                              <p class="mb-1 text-muted small">{{ $payment->payment_date->format('M d, Y') }} · <span class="pill-badge pill-success">{{ $payment->payment_method }}</span></p>
                              <p class="mb-0 small">Amount: {{ number_format($payment->amount, 2) }} Ksh</p>
                            </div>
                            <a href="{{ route('finance.payments.receipt.view', $payment->id) }}" class="btn btn-sm btn-ghost-strong">View</a>
                          </div>
                        </div>
                      @endforeach
                    </div>
                  @else
                    <p class="text-muted mb-0">No payments yet.</p>
                  @endif
                </div>
              </div>
            </div>
            @include('students.partials.communications_tab')
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Balance Transfer Modal (archived student -> any active student) --}}
@if($student->archive && auth()->user())
<div class="modal fade" id="siblingBalanceTransferModal" tabindex="-1" aria-labelledby="siblingBalanceTransferModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ route('finance.sibling-balance-transfer.store') }}">
        @csrf
        <input type="hidden" name="from_student_id" value="{{ $student->id }}">
        <div class="modal-header">
          <h5 class="modal-title" id="siblingBalanceTransferModalLabel">Transfer fee balance</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning mb-3">
            <div class="fw-semibold mb-1">This will move the outstanding invoice balance.</div>
            <div class="small">
              The archived student’s invoice items will be reduced until their balance is cleared, and an equivalent charge will be added to the selected student’s current term invoice.
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">From (archived student)</label>
            <input class="form-control" value="{{ $student->full_name }} ({{ $student->admission_number }})" disabled>
          </div>

          <div class="mb-3">
            <label class="form-label">To (active student) <span class="text-danger">*</span></label>
            @include('partials.student_live_search', [
              'hiddenInputId' => 'balanceTransferToStudentId',
              'hiddenInputName' => 'to_student_id',
              'displayInputId' => 'balanceTransferToStudentSearch',
              'resultsId' => 'balanceTransferToStudentResults',
              'placeholder' => 'Type name or admission #',
              'includeAlumniArchived' => false,
            ])
            <div class="form-text">Search and select any active student.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost-strong" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-settings-primary">
            <i class="bi bi-arrow-left-right"></i> Transfer balance
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif

{{-- Demote Student Modal --}}
@if(!$student->is_alumni && $student->classroom_id)
<div class="modal fade" id="demoteStudentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('academics.promotions.demote', $student) }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Demote Student</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i> This will move <strong>{{ $student->full_name }}</strong> to a different class. This action will be recorded in the academic history.
          </div>
          
          <div class="mb-3">
            <label class="form-label">Select Class <span class="text-danger">*</span></label>
            <select name="classroom_id" class="form-select" required id="demoteClassroomSelect">
              <option value="">-- Select Class --</option>
              @foreach(\App\Models\Academics\Classroom::orderBy('name')->get() as $classroom)
                <option value="{{ $classroom->id }}" {{ $classroom->id == $student->classroom_id ? 'disabled' : '' }}>
                  {{ $classroom->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Select Stream (Optional)</label>
            <select name="stream_id" class="form-select" id="demoteStreamSelect">
              <option value="">-- No Stream --</option>
            </select>
            <small class="text-muted">Select a stream after choosing a class</small>
          </div>

          @php
            $demotionAcademic = \App\Support\AcademicContext::forView();
          @endphp
          @include('partials.academic_year_term_selects', array_merge($demotionAcademic, [
            'yearCol' => 'mb-3',
            'termCol' => 'mb-3',
            'yearRequired' => true,
            'termRequired' => true,
          ]))

          <div class="mb-3">
            <label class="form-label">Demotion Date <span class="text-danger">*</span></label>
            <input type="date" name="demotion_date" class="form-control" value="{{ date('Y-m-d') }}" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Reason for Demotion <span class="text-danger">*</span></label>
            <textarea name="reason" class="form-control" rows="3" required placeholder="Enter the reason for demoting this student..."></textarea>
            <small class="text-muted">This reason will be recorded in the academic history.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-arrow-down-circle"></i> Demote Student
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif

@if(!empty($parentAccounts))
  @foreach($parentAccounts as $account)
  <div class="modal fade" id="resetParentPasswordModal{{ $account['user_id'] }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-key"></i> Reset password — {{ $account['name'] ?? 'Parent' }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('students.parent-credentials.reset', $student->id) }}" method="POST"
              class="js-parent-cred-reset"
              data-account-name="{{ e($account['name'] ?? 'this parent') }}">
          @csrf
          <input type="hidden" name="user_id" value="{{ $account['user_id'] }}">
          <div class="modal-body">
            <div class="alert alert-info mb-3">
              Login: <strong>{{ $account['login'] ?? ($account['phone'] ?? '—') }}</strong>.
              The temporary password will appear on this page after reset; optionally also send email/SMS.
              App PIN cannot be reset from the server.
            </div>
            <div class="mb-3">
              <label class="form-label">Password options</label>
              <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="password_option" id="parentPwRandom{{ $account['user_id'] }}" value="random" checked>
                <label class="form-check-label" for="parentPwRandom{{ $account['user_id'] }}">Generate random password (8 characters)</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="password_option" id="parentPwCustom{{ $account['user_id'] }}" value="custom">
                <label class="form-check-label" for="parentPwCustom{{ $account['user_id'] }}">Set custom password</label>
              </div>
            </div>
            <div class="mb-3 js-custom-password-field" style="display: none;">
              <label class="form-label">Custom password</label>
              <input type="text" name="new_password" class="form-control" placeholder="Min 6 characters" minlength="6" autocomplete="off">
            </div>
            <div class="form-check">
              <input type="hidden" name="share" value="0">
              <input class="form-check-input" type="checkbox" name="share" value="1" id="parentPwShare{{ $account['user_id'] }}" checked>
              <label class="form-check-label" for="parentPwShare{{ $account['user_id'] }}">Also send via email / SMS when contact details exist</label>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> Reset password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endforeach
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.js-parent-cred-reset').forEach(function(form) {
    form.querySelectorAll('input[name="password_option"]').forEach(function(radio) {
      radio.addEventListener('change', function() {
        const field = form.querySelector('.js-custom-password-field');
        const input = field ? field.querySelector('input') : null;
        if (!field || !input) return;
        if (this.value === 'custom') {
          field.style.display = 'block';
          input.required = true;
        } else {
          field.style.display = 'none';
          input.required = false;
          input.value = '';
        }
      });
    });
    form.addEventListener('submit', function(e) {
      const selected = form.querySelector('input[name="password_option"]:checked');
      if (selected && selected.value === 'custom') {
        const custom = form.querySelector('input[name="new_password"]');
        if (!custom || custom.value.length < 6) {
          e.preventDefault();
          alert('Custom password must be at least 6 characters.');
          return;
        }
      }
      const name = form.getAttribute('data-account-name') || 'this parent';
      if (!confirm('Reset password for ' + name + '? They must change it on next sign-in.')) {
        e.preventDefault();
      }
    });
  });

  const classroomSelect = document.getElementById('demoteClassroomSelect');
  const streamSelect = document.getElementById('demoteStreamSelect');

  if (classroomSelect && streamSelect) {
    classroomSelect.addEventListener('change', function() {
      const classroomId = this.value;
      streamSelect.innerHTML = '<option value="">-- No Stream --</option>';

      if (classroomId) {
        fetch(`/students/streams?classroom_id=${classroomId}`, {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
        .then(response => response.json())
        .then(data => {
          if (data && data.length > 0) {
            data.forEach(stream => {
              const option = document.createElement('option');
              option.value = stream.id;
              option.textContent = stream.name;
              streamSelect.appendChild(option);
            });
          }
        })
        .catch(error => {
          console.error('Error fetching streams:', error);
        });
      }
    });
  }
});
</script>
@endpush
@endsection
