export interface VerificationMeta {
  code: string
  label: string
  badgeClass: string
  dotClass: string
}

export function resolveVerificationMeta(status?: string | null): VerificationMeta {
  const key = String(status || 'unverified').toLowerCase()

  switch (key) {
    case 'official':
      return {
        code: 'official',
        label: 'DATA RESMI PEMERINTAH',
        badgeClass: 'bg-[#C9F330] text-[#142608] border-[#C9F330]',
        dotClass: 'bg-[#142608]',
      }
    case 'company_publication':
    case 'verified':
      return {
        code: 'company_publication',
        label: 'DATA PUBLIKASI PERUSAHAAN',
        badgeClass: 'bg-[#F4FCE3] text-[#4D7C0F] border-[#82B82E]/35',
        dotClass: 'bg-[#5C9A11]',
      }
    case 'scientific_publication':
    case 'research':
      return {
        code: 'scientific_publication',
        label: 'PUBLIKASI ILMIAH',
        badgeClass: 'bg-[#EEF4EB] text-[#142608] border-[#5C9A11]/25',
        dotClass: 'bg-[#82B82E]',
      }
    case 'secondary_source':
    case 'reviewed':
    case 'estimated':
      return {
        code: 'secondary_source',
        label: 'SUMBER SEKUNDER',
        badgeClass: 'bg-[#F9FBF6] text-[#111C10] border-[#E4EAE5]',
        dotClass: 'bg-[#5A6B58]',
      }
    case 'historical':
      return {
        code: 'historical',
        label: 'DATA HISTORIS',
        badgeClass: 'bg-[#F9FBF6] text-[#5A6B58] border-[#E4EAE5]',
        dotClass: 'bg-[#6D827A]',
      }
    default:
      return {
        code: 'unverified',
        label: 'BELUM TERVERIFIKASI',
        badgeClass: 'bg-amber-50 text-amber-900 border-amber-200',
        dotClass: 'bg-amber-500',
      }
  }
}

export function safeExternalUrl(raw?: string | null): string | null {
  if (!raw || typeof raw !== 'string') return null
  try {
    const parsed = new URL(raw)
    if (parsed.protocol === 'https:' || parsed.protocol === 'http:') {
      return parsed.href
    }
  } catch {
    return null
  }
  return null
}

export function formatIdNumber(val: number | string | null | undefined, maxDecimals = 2): string {
  if (val === null || val === undefined || val === '') return 'Data belum tersedia'
  const num = typeof val === 'string' ? parseFloat(val) : val
  if (isNaN(num)) return 'Data belum tersedia'
  return new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: 0,
    maximumFractionDigits: maxDecimals,
  }).format(num)
}

export function formatCoord(val: number | string | null | undefined, isLat: boolean): string {
  if (val === null || val === undefined || val === '') return 'Data belum tersedia'
  const num = Number(val)
  if (isNaN(num)) return 'Data belum tersedia'
  const dir = isLat ? (num < 0 ? 'LS' : 'LU') : (num < 0 ? 'BB' : 'BT')
  return `${Math.abs(num).toFixed(4).replace('.', ',')}° ${dir}`
}
