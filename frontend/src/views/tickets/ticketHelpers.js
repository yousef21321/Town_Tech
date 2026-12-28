export const TICKET_STATUS = {
  pending_tester_review: { label: 'Pending Tester Review', labelAr: 'بانتظار مراجعة المختبر', color: 'warning' },
  waiting_industor_approval: { label: 'Awaiting Industor', labelAr: 'بانتظار موافقة طالب التصميم', color: 'warning' },
  waiting_tester_review: { label: 'Awaiting Tester', labelAr: 'بانتظار رد المختبر', color: 'warning' },
  pending_payment: { label: 'Pending Payment', labelAr: 'بانتظار الدفع', color: 'danger' },
  approved_by_tester: { label: 'Available', labelAr: 'متاح للمصممين', color: 'info' },
  accepted: { label: 'Accepted', labelAr: 'تم استلام المصمم', color: 'primary' },
  modification_requested: { label: 'Modification Requested', labelAr: 'مطلوب تعديل', color: 'warning' },
  in_progress: { label: 'In Progress', labelAr: 'قيد التنفيذ', color: 'warning' },
  awaiting_qa: { label: 'Awaiting QA', labelAr: 'بانتظار مراجعة الجودة', color: 'secondary' },
  completed: { label: 'Completed', labelAr: 'مكتمل ومُسلّم', color: 'success' },
  rejected_qa: { label: 'Rejected by QA', labelAr: 'مرفوض من الجودة', color: 'danger' },
  rejected_by_industor: { label: 'Rejected by Industor', labelAr: 'مرفوض من طالب التصميم', color: 'dark' },
  rejected_by_tester: { label: 'Rejected by Tester', labelAr: 'مرفوض من المختبر', color: 'dark' },
  cancelled: { label: 'Cancelled', labelAr: 'ملغي', color: 'dark' },
}

function resolveLang(locale) {
  if (locale) return locale
  if (typeof document !== 'undefined' && document.documentElement?.lang) {
    return document.documentElement.lang
  }
  return 'ar'
}

export function statusMeta(status, locale) {
  const entry = TICKET_STATUS[status]
  if (!entry) return { label: status, color: 'light' }
  const isAr = resolveLang(locale) === 'ar'
  return {
    label: isAr ? entry.labelAr : entry.label,
    color: entry.color,
  }
}

export function formatDate(value) {
  if (!value) return '-'
  return new Date(value).toLocaleString()
}

export function deadlineMeta(deadline, status, locale) {
  if (!deadline) return null
  if (['completed', 'cancelled', 'rejected_by_industor', 'rejected_by_tester'].includes(status)) {
    return null
  }
  const isAr = resolveLang(locale) === 'ar'
  const diffMs = new Date(deadline).getTime() - Date.now()
  if (Number.isNaN(diffMs)) return null

  const absHours = Math.floor(Math.abs(diffMs) / 3600000)
  const days = Math.floor(absHours / 24)
  const remHours = absHours % 24

  if (diffMs < 0) {
    const text = days > 0
      ? (isAr ? `متأخر ${days}ي ${remHours}س` : `Overdue ${days}d ${remHours}h`)
      : (isAr ? `متأخر ${Math.max(1, absHours)}س` : `Overdue ${Math.max(1, absHours)}h`)
    return { label: text, variant: 'danger', overdue: true }
  }

  if (absHours < 48) {
    const text = days > 0
      ? (isAr ? `متبقي ${days}ي ${remHours}س` : `${days}d ${remHours}h left`)
      : (isAr ? `متبقي ${Math.max(1, absHours)}س` : `${Math.max(1, absHours)}h left`)
    return { label: text, variant: 'warning', overdue: false }
  }

  const text = isAr ? `متبقي ${days} يوم` : `${days}d left`
  return { label: text, variant: 'success', overdue: false }
}

export function getTicketStageIndex(status) {
  switch (status) {
    case 'pending_tester_review':
      return 1
    case 'waiting_industor_approval':
    case 'waiting_tester_review':
      return 1
    case 'pending_payment':
      return 2
    case 'approved_by_tester':
    case 'accepted':
    case 'modification_requested':
    case 'in_progress':
    case 'rejected_qa':
      return 3
    case 'awaiting_qa':
      return 4
    case 'completed':
      return 5
    default:
      return 0
  }
}

export function isCancelledStatus(status) {
  return ['cancelled', 'rejected_by_industor', 'rejected_by_tester'].includes(status)
}
