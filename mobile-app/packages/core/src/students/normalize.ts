import type {
  StudentDetail,
  StudentListFilters,
  StudentListQueryParams,
  StudentRecord,
  StudentSummary,
} from '../types/student';
import { mapEmergencyContact, mapGuardians, mapParentBlock, mapSiblings } from './family';
import { resolvePersonFullName } from '../utils/personName';

export function toStudentSummary(
  raw: StudentRecord,
  gradeLevel?: number | string | null,
): StudentSummary {
  const classroomId = raw.classroom_id ?? raw.class_id ?? null;
  return {
    id: raw.id,
    admissionNumber: raw.admission_number ?? '',
    fullName: resolvePersonFullName(raw),
    className: raw.class_name ?? null,
    streamName: raw.stream_name ?? null,
    classroomId,
    streamId: raw.stream_id ?? null,
    gender: (raw.gender ?? 'other').toLowerCase(),
    enrollmentStatus: (raw.status ?? 'active') as StudentSummary['enrollmentStatus'],
    feeStatus:
      raw.fee_status === 'pending' || raw.fee_status === 'cleared'
        ? raw.fee_status
        : null,
    avatarUrl: raw.avatar ?? null,
    gradeLevel: gradeLevel ?? null,
  };
}

export function toStudentDetail(raw: StudentRecord, gradeLevel?: number | string | null): StudentDetail {
  const summary = toStudentSummary(raw, gradeLevel);
  return {
    ...summary,
    dateOfBirth: raw.date_of_birth ?? null,
    phone: raw.phone ?? null,
    email: raw.email ?? null,
    admissionDate: raw.admission_date ?? null,
    enrollmentYear: raw.enrollment_year ?? null,
    enrollmentTerm: raw.enrollment_term ?? null,
    address: raw.address ?? raw.residential_area ?? null,
    category: raw.category ?? null,
    nemisNumber: raw.nemis_number ?? null,
    outstandingBalance: raw.outstanding_balance ?? null,
    parent: mapParentBlock(raw.parent),
    guardians: mapGuardians(raw.guardians),
    emergencyContact: mapEmergencyContact(raw),
    tripId: raw.trip_id ?? null,
    tripName: raw.trip_name ?? null,
    tripVehicle: raw.trip_vehicle ?? null,
    dropOffPointId: raw.drop_off_point_id ?? null,
    dropOffPointName: raw.drop_off_point_name ?? null,
    dropOffPointOther: raw.drop_off_point_other ?? null,
    transportSummary: raw.transport?.summary ?? null,
    transportMorning: raw.transport?.morning
      ? {
          tripId: raw.transport.morning.trip_id ?? null,
          tripName: raw.transport.morning.trip_name ?? null,
          vehicle: raw.transport.morning.vehicle ?? null,
          vehiclePhotoUrl: raw.transport.morning.vehicle_photo_url ?? null,
          driverName: raw.transport.morning.driver_name ?? null,
          driverPhone: raw.transport.morning.driver_phone ?? null,
          driverPhotoUrl: raw.transport.morning.driver_photo_url ?? null,
          dropOffPointId: raw.transport.morning.drop_off_point_id ?? null,
          dropOffPoint: raw.transport.morning.drop_off_point ?? null,
        }
      : null,
    transportEvening: raw.transport?.evening
      ? {
          tripId: raw.transport.evening.trip_id ?? null,
          tripName: raw.transport.evening.trip_name ?? null,
          vehicle: raw.transport.evening.vehicle ?? null,
          vehiclePhotoUrl: raw.transport.evening.vehicle_photo_url ?? null,
          driverName: raw.transport.evening.driver_name ?? null,
          driverPhone: raw.transport.evening.driver_phone ?? null,
          driverPhotoUrl: raw.transport.evening.driver_photo_url ?? null,
          dropOffPointId: raw.transport.evening.drop_off_point_id ?? null,
          dropOffPoint: raw.transport.evening.drop_off_point ?? null,
        }
      : null,
    preferredHospital: raw.preferred_hospital ?? null,
    hasAllergies: Boolean(raw.has_allergies),
    allergiesNotes: raw.allergies_notes ?? null,
    isFullyImmunized: raw.is_fully_immunized ?? null,
    bloodGroup: raw.blood_group ?? null,
    religion: raw.religion ?? null,
    nationality: raw.nationality ?? null,
    countyOfBirth: raw.county_of_birth ?? null,
    subCountyOfBirth: raw.sub_county_of_birth ?? null,
    locationOfBirth: raw.location_of_birth ?? null,
    birthCertificateEntryNo: raw.birth_certificate_entry_no ?? null,
    medicalCondition: raw.medical_condition ?? null,
    learnerInterests: raw.learner_interests ?? [],
    orphanStatus: raw.orphan_status ?? null,
    hasSpecialNeeds: Boolean(raw.has_special_needs),
    disabilityType: raw.disability_type ?? null,
    siblings: mapSiblings(raw.siblings),
  };
}

export function buildStudentQueryParams(
  filters: StudentListFilters,
  page: number,
): StudentListQueryParams {
  const params: StudentListQueryParams = {
    page,
    per_page: filters.perPage ?? 25,
  };
  if (filters.search?.trim()) {
    params.search = filters.search.trim();
  }
  if (filters.classroomId != null) {
    params.class_id = filters.classroomId;
  }
  if (filters.streamId != null) {
    params.stream_id = filters.streamId;
  }
  return params;
}

export function applyStudentClientFilters(
  items: StudentSummary[],
  filters: StudentListFilters,
): StudentSummary[] {
  let result = items;

  if (filters.gender && filters.gender !== 'all') {
    result = result.filter((s) => s.gender === filters.gender);
  }

  if (filters.status && filters.status !== 'all') {
    if (filters.status === 'active') {
      result = result.filter((s) => s.enrollmentStatus === 'active');
    } else if (filters.status === 'fee_pending') {
      result = result.filter((s) => s.feeStatus === 'pending');
    } else if (filters.status === 'fee_cleared') {
      result = result.filter((s) => s.feeStatus === 'cleared');
    }
  }

  if (filters.gradeLevel != null && filters.gradeLevel !== '' && filters.classroomId == null) {
    result = result.filter(
      (s) => s.gradeLevel != null && String(s.gradeLevel) === String(filters.gradeLevel),
    );
  }

  return result;
}
