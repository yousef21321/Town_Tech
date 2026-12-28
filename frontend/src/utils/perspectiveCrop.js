/**
 * Solve 8x8 linear system Ax = b via Gaussian elimination with partial pivoting
 * to compute the exact 3x3 projective homography mapping destination rectangle -> source quad.
 */
function solveHomography(dstPts, srcPts) {
  const A = []
  const b = []
  for (let i = 0; i < 4; i++) {
    const [x, y] = dstPts[i]
    const [u, v] = srcPts[i]
    A.push([x, y, 1, 0, 0, 0, -u * x, -u * y])
    b.push(u)
    A.push([0, 0, 0, x, y, 1, -v * x, -v * y])
    b.push(v)
  }
  const n = 8
  for (let col = 0; col < n; col++) {
    let maxRow = col
    for (let r = col + 1; r < n; r++) {
      if (Math.abs(A[r][col]) > Math.abs(A[maxRow][col])) maxRow = r
    }
    ;[A[col], A[maxRow]] = [A[maxRow], A[col]]
    ;[b[col], b[maxRow]] = [b[maxRow], b[col]]
    const pivot = A[col][col] || 1e-12
    for (let r = col + 1; r < n; r++) {
      const f = A[r][col] / pivot
      for (let c = col; c < n; c++) A[r][c] -= f * A[col][c]
      b[r] -= f * b[col]
    }
  }
  const h = new Array(8).fill(0)
  for (let r = n - 1; r >= 0; r--) {
    let sum = b[r]
    for (let c = r + 1; c < n; c++) sum -= A[r][c] * h[c]
    h[r] = sum / (A[r][r] || 1e-12)
  }
  return [h[0], h[1], h[2], h[3], h[4], h[5], h[6], h[7], 1]
}

/**
 * Dewarp a 4-corner normalized quad (TL, TR, BR, BL) from an HTMLImageElement
 * into a crisp, front-facing flat HTMLCanvasElement using exact bilinear projective sampling.
 */
export function dewarpQuadToCanvas(imgEl, cornersNorm, maxDim = 900) {
  const sw = imgEl.naturalWidth
  const sh = imgEl.naturalHeight
  const srcCanvas = document.createElement('canvas')
  srcCanvas.width = sw
  srcCanvas.height = sh
  const sctx = srcCanvas.getContext('2d')
  sctx.drawImage(imgEl, 0, 0)
  const srcData = sctx.getImageData(0, 0, sw, sh).data

  const pts = cornersNorm.map(c => [c.x * sw, c.y * sh])
  const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1])
  const rawW = Math.max(dist(pts[0], pts[1]), dist(pts[3], pts[2]))
  const rawH = Math.max(dist(pts[0], pts[3]), dist(pts[1], pts[2]))
  const scale = Math.min(1, maxDim / Math.max(1, rawW, rawH))
  const dw = Math.max(40, Math.round(rawW * scale))
  const dh = Math.max(40, Math.round(rawH * scale))

  const dstPts = [[0, 0], [dw - 1, 0], [dw - 1, dh - 1], [0, dh - 1]]
  const H = solveHomography(dstPts, pts)

  const outCanvas = document.createElement('canvas')
  outCanvas.width = dw
  outCanvas.height = dh
  const octx = outCanvas.getContext('2d')
  const outImg = octx.createImageData(dw, dh)
  const out = outImg.data

  for (let y = 0; y < dh; y++) {
    for (let x = 0; x < dw; x++) {
      const denom = H[6] * x + H[7] * y + 1
      const sx = (H[0] * x + H[1] * y + H[2]) / denom
      const sy = (H[3] * x + H[4] * y + H[5]) / denom
      const oi = (y * dw + x) * 4

      if (sx >= 0 && sx < sw - 1 && sy >= 0 && sy < sh - 1) {
        const x0 = Math.floor(sx)
        const y0 = Math.floor(sy)
        const fx = sx - x0
        const fy = sy - y0
        const i00 = (y0 * sw + x0) * 4
        const i10 = i00 + 4
        const i01 = i00 + sw * 4
        const i11 = i01 + 4
        const w00 = (1 - fx) * (1 - fy)
        const w10 = fx * (1 - fy)
        const w01 = (1 - fx) * fy
        const w11 = fx * fy
        out[oi]     = srcData[i00] * w00 + srcData[i10] * w10 + srcData[i01] * w01 + srcData[i11] * w11
        out[oi + 1] = srcData[i00 + 1] * w00 + srcData[i10 + 1] * w10 + srcData[i01 + 1] * w01 + srcData[i11 + 1] * w11
        out[oi + 2] = srcData[i00 + 2] * w00 + srcData[i10 + 2] * w10 + srcData[i01 + 2] * w01 + srcData[i11 + 2] * w11
        out[oi + 3] = 255
      } else {
        out[oi + 3] = 0
      }
    }
  }
  octx.putImageData(outImg, 0, 0)
  return outCanvas
}

/**
 * Stitch 1 or more straightened panel canvases side-by-side onto a single transparent PNG Blob
 * with clean transparent wall gaps between panels!
 */
export function stitchPanelsToPngBlob(panelCanvases, gapRatio = 0.045) {
  return new Promise((resolve, reject) => {
    if (!panelCanvases.length) return reject(new Error('No panels'))
    const targetH = Math.min(900, Math.max(...panelCanvases.map(c => c.height)))
    const scaled = panelCanvases.map(c => {
      const s = targetH / Math.max(1, c.height)
      return { canvas: c, w: Math.max(20, Math.round(c.width * s)), h: targetH }
    })
    const gapPx = panelCanvases.length > 1 ? Math.round(targetH * gapRatio) : 0
    const totalW = scaled.reduce((sum, p) => sum + p.w, 0) + gapPx * (scaled.length - 1)

    const out = document.createElement('canvas')
    out.width = totalW
    out.height = targetH
    const ctx = out.getContext('2d')
    ctx.clearRect(0, 0, totalW, targetH)

    let curX = 0
    for (const p of scaled) {
      ctx.drawImage(p.canvas, curX, 0, p.w, p.h)
      curX += p.w + gapPx
    }
    out.toBlob(blob => (blob ? resolve(blob) : reject(new Error('Blob failed'))), 'image/png')
  })
}
