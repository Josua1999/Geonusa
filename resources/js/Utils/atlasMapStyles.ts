import * as maplibregl from 'maplibre-gl'

export type GeneratorFuelKey =
  | 'geothermal'
  | 'solar'
  | 'hydro'
  | 'gas'
  | 'coal'
  | 'diesel'
  | 'wind'
  | 'other'

export interface FuelHexTheme {
  fuel: GeneratorFuelKey
  label: string
  shortLabel: string
  top: string
  bottom: string
  softBg: string
  textFg: string
  /** Fill path(s) in 24x24 viewBox */
  fillPath?: string
  /** Stroke path(s) in 24x24 viewBox */
  strokePath?: string
}

export const VOLT_COLORS = {
  500: '#d62728',
  275: '#9467bd',
  150: '#1f77b4',
  70: '#2ca02c',
  other: '#666666',
} as const

export const PLANT_COLORS: Record<string, string> = {
  PLTU: '#334155',
  PLTGU: '#EA580C',
  PLTG: '#F97316',
  PLTA: '#0284C7',
  PLTM: '#0EA5E9',
  PLTMH: '#0EA5E9',
  PLTP: '#16A34A',
  PLTS: '#D97706',
  PLTB: '#0891B2',
  PLTD: '#92400E',
  PLTMG: '#FB923C',
  PLTSa: '#65A30D',
  'PLT Biomas': '#65A30D',
  'PLT Biomass': '#65A30D',
  PLTBm: '#65A30D',
  PLTBg: '#65A30D',
  PLTAL: '#0369A1',
  BESS: '#7C3AED',
}

export const PLANT_DARK_TEXT = ['PLTG', 'PLTM', 'PLTMH', 'PLTS', 'PLTB', 'PLTMG', 'PLTBg']

/**
 * Rounded pointy-top hexagon SVG path in a 24x24 viewBox (matched pixel-for-pixel with canvas map icons).
 */
export const HEX_ICON_SVG_PATH =
  'M10.7 2.15a2.6 2.6 0 0 1 2.6 0l6.4 3.7a2.6 2.6 0 0 1 1.3 2.25v7.8a2.6 2.6 0 0 1-1.3 2.25l-6.4 3.7a2.6 2.6 0 0 1-2.6 0l-6.4-3.7A2.6 2.6 0 0 1 3 15.9V8.1a2.6 2.6 0 0 1 1.3-2.25l6.4-3.7z'

export const FUEL_HEX_THEMES: Record<GeneratorFuelKey, FuelHexTheme> = {
  geothermal: {
    fuel: 'geothermal',
    label: 'PLTP Panas Bumi',
    shortLabel: 'Panas Bumi',
    top: '#22C55E',
    bottom: '#14532D',
    softBg: '#E6F5E6',
    textFg: '#14532D',
    fillPath: 'M13.3 4.2L6.8 13h4.3l-1 6.8L17.2 11h-4.3l.4-6.8z',
  },
  coal: {
    fuel: 'coal',
    label: 'PLTU Batubara',
    shortLabel: 'Batubara',
    top: '#475569',
    bottom: '#1E293B',
    softBg: '#EAECEF',
    textFg: '#1E293B',
    fillPath: 'M12 4.6l6.2 3.5v7.8L12 19.4l-6.2-3.5V8.1L12 4.6zm0 3.7L8.6 10.2v3.6L12 15.7l3.4-1.9v-3.6L12 8.3z',
  },
  hydro: {
    fuel: 'hydro',
    label: 'PLTA Hidro',
    shortLabel: 'Hidro',
    top: '#0EA5E9',
    bottom: '#0369A1',
    softBg: '#E0F2FE',
    textFg: '#075985',
    fillPath: 'M12 4.3c0 0-5.4 6.1-5.4 10.1a5.4 5.4 0 0 0 10.8 0C17.4 10.4 12 4.3 12 4.3zm-1.4 12.1a3.2 3.2 0 0 1-1.6-2.7c0-.4.3-.7.7-.7s.7.3.7.7c0 .8.4 1.4 1 1.7.3.2.4.6.2.9-.2.3-.6.3-1 .1z',
  },
  solar: {
    fuel: 'solar',
    label: 'PLTS Surya',
    shortLabel: 'Surya',
    top: '#FBBF24',
    bottom: '#D97706',
    softBg: '#FEF3C7',
    textFg: '#92400E',
    fillPath: 'M12 8.2a3.8 3.8 0 1 0 0 7.6 3.8 3.8 0 0 0 0-7.6z',
    strokePath: 'M12 4.2v1.6M12 18.2v1.6M4.2 12h1.6M18.2 12h1.6M6.5 6.5l1.1 1.1M16.4 16.4l1.1 1.1M17.5 6.5l-1.1 1.1M7.6 16.4l-1.1 1.1',
  },
  gas: {
    fuel: 'gas',
    label: 'PLTGU Gas',
    shortLabel: 'Gas & Uap',
    top: '#F97316',
    bottom: '#C2410C',
    softBg: '#FFEDD5',
    textFg: '#9A3412',
    fillPath: 'M12.6 4.2c.2 2.4-1.5 3.9-2.8 5.4-1.3 1.5-2 2.9-2 4.6a4.2 4.2 0 0 0 8.4 0c0-2.3-1.3-4-2.4-5.4-.4-.5-.4-1.2-.1-1.9-.6.4-1.1 1-1.2 1.7l.1-4.4z',
  },
  diesel: {
    fuel: 'diesel',
    label: 'PLTD Diesel',
    shortLabel: 'Diesel',
    top: '#A16207',
    bottom: '#713F12',
    softBg: '#F5EFE6',
    textFg: '#713F12',
    fillPath: 'M8.5 5.8h7v2.4l1.8 1.6V17a1.2 1.2 0 0 1-1.2 1.2H7.9A1.2 1.2 0 0 1 6.7 17V9.8l1.8-1.6V5.8zm3.5 5a2.1 2.1 0 1 0 0 4.2 2.1 2.1 0 0 0 0-4.2z',
  },
  wind: {
    fuel: 'wind',
    label: 'PLTB Angin',
    shortLabel: 'Angin / Bayu',
    top: '#06B6D4',
    bottom: '#0E7490',
    softBg: '#CFFAFE',
    textFg: '#155E75',
    fillPath: 'M12 10.6a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8zm0-6.2l1.2 5.4h-2.4L12 4.4zm6 11.4l-4.5-3.4 1.2-2L18 15.8zm-12 0l3.3-5.4 1.2 2L6 15.8z',
  },
  other: {
    fuel: 'other',
    label: 'Biomassa / BESS',
    shortLabel: 'Biomassa / Lainnya',
    top: '#84CC16',
    bottom: '#3F6212',
    softBg: '#ECFCCB',
    textFg: '#3F6212',
    fillPath: 'M18.2 5.8c-5.4.2-10.4 3.6-10.4 9.1 0 1.2.4 2.2 1 3h1.6c.1-1.3.8-2.7 2.1-3.9 1.6-1.5 3.6-2.9 5.7-8.2z',
    strokePath: 'M6.4 18.8l3.5-3.5',
  },
}

export const LEGEND_PLANT_NODES: FuelHexTheme[] = [
  FUEL_HEX_THEMES.geothermal,
  FUEL_HEX_THEMES.coal,
  FUEL_HEX_THEMES.hydro,
  FUEL_HEX_THEMES.solar,
  FUEL_HEX_THEMES.gas,
  FUEL_HEX_THEMES.diesel,
  FUEL_HEX_THEMES.wind,
  FUEL_HEX_THEMES.other,
]

export const operationalPointExpr: any = [
  'any',
  ['==', ['get', 'development_status'], 'operation'],
  ['>', ['coalesce', ['get', 'installed_capacity_mw'], 0], 0],
]

export const voltColorExpr: any = [
  'match',
  ['get', 'kv'],
  750, VOLT_COLORS[500],
  500, VOLT_COLORS[500],
  275, VOLT_COLORS[275],
  230, VOLT_COLORS[275],
  150, VOLT_COLORS[150],
  70, VOLT_COLORS[70],
  VOLT_COLORS.other,
]

export const isPlannedExpr: any = ['==', ['get', 'planned'], true]
export const isIcExpr: any = ['==', ['get', 'ic'], true]
export const isIcLowExpr: any = ['==', ['get', 'ic_low'], true]

const baseLineWExpr: any = [
  'case',
  isIcExpr,
  ['+', ['coalesce', ['get', 'weight'], 1.5], 1.4],
  ['coalesce', ['get', 'weight'], 1.5],
]

export const lineWidthExpr: any = [
  'interpolate',
  ['linear'],
  ['zoom'],
  4, ['*', 0.72, baseLineWExpr],
  7, baseLineWExpr,
  11, ['*', 1.35, baseLineWExpr],
]

const glowOffsetExpr: any = ['case', isIcExpr, 3.2, 2.2]

export const lineCasingWidthExpr: any = [
  'interpolate',
  ['linear'],
  ['zoom'],
  4, ['+', ['*', 0.72, baseLineWExpr], glowOffsetExpr],
  7, ['+', baseLineWExpr, glowOffsetExpr],
  11, ['+', ['*', 1.35, baseLineWExpr], glowOffsetExpr],
]

export const lineHighlightWidthExpr: any = [
  'interpolate',
  ['linear'],
  ['zoom'],
  4, ['+', ['*', 0.72, baseLineWExpr], 2.8],
  7, ['+', baseLineWExpr, 3.0],
  11, ['+', ['*', 1.35, baseLineWExpr], 3.4],
]

export const plantColorExpr: any = [
  'match',
  ['get', 'tech'],
  ...Object.entries(PLANT_COLORS).flat(),
  '#65A30D',
]

export const plantBaseRadiusExpr: any = [
  'step',
  ['coalesce', ['get', 'mw'], 0],
  7, 10, 8, 50, 10, 200, 12, 500, 15, 1000, 18, 2000, 21,
]

export const plantHexImageExpr: any = [
  'concat',
  'plt-hex-',
  [
    'match',
    ['get', 'fuel'],
    'geothermal', 'geothermal',
    'solar', 'solar',
    'hydro', 'hydro',
    'gas', 'gas',
    'coal', 'coal',
    'diesel', 'diesel',
    'wind', 'wind',
    'other',
  ],
  '-',
  ['case', isPlannedExpr, 'p', 'e'],
]

const plantMwScaleExpr: any = [
  'step',
  ['coalesce', ['get', 'mw'], 0],
  0.76,
  50, 0.88,
  200, 1.0,
  500, 1.14,
  1200, 1.28,
]

export const plantHexScaleExpr: any = [
  'interpolate',
  ['linear'],
  ['zoom'],
  4, ['*', 0.36, plantMwScaleExpr],
  7, ['*', 0.54, plantMwScaleExpr],
  10, ['*', 0.74, plantMwScaleExpr],
  13, ['*', 0.94, plantMwScaleExpr],
]

export const giClassExpr: any = [
  'match',
  ['get', 'kv_max'],
  750, '500',
  500, '500',
  275, '275',
  230, '275',
  150, '150',
  70, '70',
  '0',
]

export const giBaseScaleExpr: any = [
  '/',
  ['max', 11, ['min', 22, ['/', ['sqrt', ['coalesce', ['get', 'mva'], 0]], 3]]],
  20,
]

export function getMaskColor(theme: string): string {
  switch (theme) {
    case 'satellite':
      return '#081726'
    case 'dark':
      return '#0b1712'
    case 'topo':
      return '#d2eef5'
    case 'osm':
      return '#c5e3f0'
    default:
      return '#d4e9ec'
  }
}

export function voltStyle(kv: number): { color: string; bg: string } {
  if (kv >= 500) return { color: VOLT_COLORS[500], bg: '#FBE4E4' }
  if (kv >= 275) return { color: VOLT_COLORS[275], bg: '#EFE7F7' }
  if (kv >= 150) return { color: VOLT_COLORS[150], bg: '#E3EFF8' }
  if (kv > 0) return { color: VOLT_COLORS[70], bg: '#E5F4E5' }
  return { color: VOLT_COLORS.other, bg: '#EEEEEE' }
}

function makeCanvasImage(w: number, h: number, draw: (ctx: CanvasRenderingContext2D) => void): ImageData {
  const canvas = document.createElement('canvas')
  canvas.width = w
  canvas.height = h
  const ctx = canvas.getContext('2d') as CanvasRenderingContext2D
  draw(ctx)
  return ctx.getImageData(0, 0, w, h)
}

function traceRoundedHexagon(
  ctx: CanvasRenderingContext2D,
  cx: number,
  cy: number,
  radius: number,
  cornerRadius: number,
): void {
  const pts: Array<[number, number]> = []
  for (let i = 0; i < 6; i++) {
    const angle = (Math.PI / 3) * i - Math.PI / 2
    pts.push([cx + radius * Math.cos(angle), cy + radius * Math.sin(angle)])
  }
  const startX = (pts[5][0] + pts[0][0]) / 2
  const startY = (pts[5][1] + pts[0][1]) / 2
  ctx.beginPath()
  ctx.moveTo(startX, startY)
  for (let i = 0; i < 6; i++) {
    const curr = pts[i]
    const next = pts[(i + 1) % 6]
    ctx.arcTo(curr[0], curr[1], next[0], next[1], cornerRadius)
  }
  ctx.closePath()
}

const drawPlantHexNode =
  (theme: FuelHexTheme, planned: boolean) =>
  (ctx: CanvasRenderingContext2D): void => {
    const cx = 36
    const cy = 36
    const r = 27.5
    const cornerR = 6.2

    // 1. Subtle ambient shadow beneath hexagonal energy node
    ctx.save()
    ctx.shadowColor = 'rgba(17, 28, 16, 0.28)'
    ctx.shadowBlur = 7
    ctx.shadowOffsetX = 0
    ctx.shadowOffsetY = 2.5
    traceRoundedHexagon(ctx, cx, cy, r, cornerR)
    ctx.fillStyle = planned ? 'rgba(255, 255, 255, 0.96)' : theme.bottom
    ctx.fill()
    ctx.restore()

    if (planned) {
      // Planned RUPTL node: frosted porcelain core + crisp colored hex frame
      ctx.save()
      traceRoundedHexagon(ctx, cx, cy, r + 1.2, cornerR)
      ctx.lineWidth = 2.2
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)'
      ctx.stroke()

      traceRoundedHexagon(ctx, cx, cy, r - 1.5, Math.max(3, cornerR - 1))
      ctx.fillStyle = 'rgba(255, 255, 255, 0.96)'
      ctx.fill()
      ctx.lineWidth = 3.8
      ctx.strokeStyle = theme.bottom
      ctx.setLineDash([7, 3.5])
      ctx.stroke()
      ctx.restore()
    } else {
      // Existing operational node: crisp white halo + dual-tone gradient bevel
      ctx.save()
      traceRoundedHexagon(ctx, cx, cy, r, cornerR)
      ctx.lineWidth = 4.6
      ctx.strokeStyle = '#FFFFFF'
      ctx.lineJoin = 'round'
      ctx.stroke()

      const grad = ctx.createLinearGradient(cx - r * 0.6, cy - r, cx + r * 0.6, cy + r)
      grad.addColorStop(0, theme.top)
      grad.addColorStop(1, theme.bottom)
      ctx.fillStyle = grad
      ctx.fill()

      // Subtle inner specular highlight along upper edge
      ctx.clip()
      const highlight = ctx.createRadialGradient(cx - 8, cy - 16, 2, cx - 6, cy - 12, 34)
      highlight.addColorStop(0, 'rgba(255, 255, 255, 0.30)')
      highlight.addColorStop(0.65, 'rgba(255, 255, 255, 0.04)')
      highlight.addColorStop(1, 'rgba(255, 255, 255, 0)')
      ctx.fillStyle = highlight
      ctx.fillRect(0, 0, 72, 72)
      ctx.restore()
    }

    // 2. Centered vector energy pictogram (same 24x24 geometry as inline legend SVG)
    const iconColor = planned ? theme.bottom : '#FFFFFF'
    ctx.save()
    const scale = 1.48
    ctx.translate(cx - 12 * scale, cy - 12 * scale)
    ctx.scale(scale, scale)

    if (theme.fillPath) {
      ctx.fillStyle = iconColor
      ctx.fill(new Path2D(theme.fillPath))
    }
    if (theme.strokePath) {
      ctx.strokeStyle = iconColor
      ctx.lineWidth = 2.0
      ctx.lineCap = 'round'
      ctx.lineJoin = 'round'
      ctx.stroke(new Path2D(theme.strokePath))
    }
    ctx.restore()
  }

function tracePltpPinPath(ctx: CanvasRenderingContext2D, cx: number, cy: number, r: number, tipY: number): void {
  const d = tipY - cy
  const tanLen = Math.sqrt(Math.max(1, d * d - r * r))
  const cosA = tanLen / d
  const sinA = r / d
  const angleOffset = Math.atan2(sinA, cosA)
  const rx = r * cosA
  const ry = r * sinA

  ctx.beginPath()
  ctx.arc(cx, cy, r, Math.PI - angleOffset, angleOffset, false)
  ctx.bezierCurveTo(
    cx + rx - sinA * 15,
    cy + ry + cosA * 15,
    cx + 7.5,
    tipY - 9,
    cx + 1.8,
    tipY - 1.2,
  )
  ctx.quadraticCurveTo(cx, tipY + 0.8, cx - 1.8, tipY - 1.2)
  ctx.bezierCurveTo(
    cx - 7.5,
    tipY - 9,
    cx - rx + sinA * 15,
    cy + ry + cosA * 15,
    cx - rx,
    cy + ry,
  )
  ctx.closePath()
}

function drawPltpLocationPin(ctx: CanvasRenderingContext2D): void {
  const cx = 48
  const cy = 40
  const r = 28.5
  const tipY = 102

  const groundGrad = ctx.createRadialGradient(cx, 105.5, 1, cx, 105.5, 16)
  groundGrad.addColorStop(0, 'rgba(17, 28, 16, 0.30)')
  groundGrad.addColorStop(0.55, 'rgba(21, 128, 61, 0.14)')
  groundGrad.addColorStop(1, 'rgba(17, 28, 16, 0)')
  ctx.save()
  ctx.fillStyle = groundGrad
  ctx.beginPath()
  ctx.ellipse(cx, 105.5, 16, 4.5, 0, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()

  ctx.save()
  ctx.shadowColor = 'rgba(17, 28, 16, 0.28)'
  ctx.shadowBlur = 9
  ctx.shadowOffsetX = 0
  ctx.shadowOffsetY = 3
  tracePltpPinPath(ctx, cx, cy, r, tipY)
  ctx.lineWidth = 6.2
  ctx.strokeStyle = 'rgba(20, 83, 45, 0.18)'
  ctx.lineJoin = 'round'
  ctx.stroke()
  ctx.restore()

  ctx.save()
  tracePltpPinPath(ctx, cx, cy, r, tipY)
  ctx.lineWidth = 4.6
  ctx.strokeStyle = '#FFFFFF'
  ctx.lineJoin = 'round'
  ctx.stroke()

  const bodyGrad = ctx.createLinearGradient(cx - r, cy - r, cx + r * 0.8, tipY)
  bodyGrad.addColorStop(0, '#34D399')
  bodyGrad.addColorStop(0.32, '#16A34A')
  bodyGrad.addColorStop(1, '#14532D')
  ctx.fillStyle = bodyGrad
  ctx.fill()
  ctx.restore()

  ctx.save()
  tracePltpPinPath(ctx, cx, cy, r - 0.5, tipY - 1)
  ctx.clip()
  const glossGrad = ctx.createRadialGradient(cx - 11, cy - 15, 2, cx - 8, cy - 12, 34)
  glossGrad.addColorStop(0, 'rgba(201, 243, 48, 0.44)')
  glossGrad.addColorStop(0.58, 'rgba(201, 243, 48, 0.10)')
  glossGrad.addColorStop(1, 'rgba(201, 243, 48, 0)')
  ctx.fillStyle = glossGrad
  ctx.fillRect(10, 4, 76, 64)
  ctx.restore()

  ctx.save()
  ctx.shadowColor = 'rgba(20, 83, 45, 0.22)'
  ctx.shadowBlur = 4
  ctx.shadowOffsetY = 1.5
  ctx.fillStyle = '#FAFDF7'
  ctx.beginPath()
  ctx.arc(cx, cy, 16.4, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()

  ctx.save()
  ctx.beginPath()
  ctx.arc(cx, cy, 16.4, 0, Math.PI * 2)
  ctx.lineWidth = 1.8
  ctx.strokeStyle = '#C9F330'
  ctx.stroke()
  ctx.restore()

  ctx.save()
  ctx.fillStyle = '#15803D'
  ctx.beginPath()
  ctx.moveTo(cx + 1.4, cy - 10.0)
  ctx.lineTo(cx - 7.5, cy + 1.2)
  ctx.lineTo(cx - 1.0, cy + 1.2)
  ctx.lineTo(cx - 2.3, cy + 10.0)
  ctx.lineTo(cx + 7.5, cy - 1.2)
  ctx.lineTo(cx + 0.8, cy - 1.2)
  ctx.closePath()
  ctx.fill()

  ctx.fillStyle = '#82B82E'
  ctx.beginPath()
  ctx.moveTo(cx + 1.4, cy - 10.0)
  ctx.lineTo(cx - 4.0, cy - 1.2)
  ctx.lineTo(cx + 0.2, cy - 1.2)
  ctx.closePath()
  ctx.fill()
  ctx.restore()
}

const drawGiSquare =
  (color: string, ehv: boolean, planned: boolean) =>
  (ctx: CanvasRenderingContext2D): void => {
    const x = 12
    const size = 40
    if (planned) {
      ctx.fillStyle = 'rgba(255,255,255,0.7)'
      ctx.fillRect(x, x, size, size)
      ctx.lineWidth = 5
      ctx.strokeStyle = color
      ctx.strokeRect(x + 2.5, x + 2.5, size - 5, size - 5)
    } else {
      ctx.fillStyle = color
      ctx.fillRect(x, x, size, size)
      ctx.lineWidth = 3
      ctx.strokeStyle = '#222222'
      ctx.strokeRect(x + 1.5, x + 1.5, size - 3, size - 3)
    }
    if (ehv) {
      ctx.lineWidth = 3
      ctx.strokeStyle = 'rgba(0,0,0,0.7)'
      ctx.strokeRect(3.5, 3.5, 57, 57)
    }
  }

/**
 * Registers high-DPI canvas symbols (operational PLTP pin, hexagonal power plant nodes, and substation squares)
 * on a MapLibre map instance.
 */
export function registerAtlasMapImages(map: maplibregl.Map): void {
  if (!map.hasImage('pltp-pin-operational')) {
    map.addImage('pltp-pin-operational', makeCanvasImage(96, 112, drawPltpLocationPin), { pixelRatio: 2 })
  }

  for (const theme of Object.values(FUEL_HEX_THEMES)) {
    for (const planned of [false, true]) {
      const id = `plt-hex-${theme.fuel}-${planned ? 'p' : 'e'}`
      if (!map.hasImage(id)) {
        map.addImage(id, makeCanvasImage(72, 72, drawPlantHexNode(theme, planned)), { pixelRatio: 2 })
      }
    }
  }

  const classes: Array<[string, string, boolean]> = [
    ['500', VOLT_COLORS[500], true],
    ['275', VOLT_COLORS[275], true],
    ['150', VOLT_COLORS[150], false],
    ['70', VOLT_COLORS[70], false],
    ['0', VOLT_COLORS.other, false],
  ]
  for (const [cls, color, ehv] of classes) {
    for (const planned of [false, true]) {
      const id = `gi-${cls}-${planned ? 'p' : 'e'}`
      if (!map.hasImage(id)) {
        map.addImage(id, makeCanvasImage(64, 64, drawGiSquare(color, ehv, planned)), { pixelRatio: 2 })
      }
    }
  }
}
