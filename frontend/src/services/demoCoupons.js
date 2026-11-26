import { demoCoupons } from '../data/checkoutDemo'

const usageStorageKey = 'noma-demo-coupon-usages'

function readUsages() {
  if (typeof localStorage === 'undefined') return []
  try {
    const value = JSON.parse(localStorage.getItem(usageStorageKey) || '[]')
    return Array.isArray(value) ? value : []
  } catch {
    return []
  }
}

export function validateDemoCoupon(rawCode, purchaseAmount, now = new Date()) {
  const code = String(rawCode || '').trim().toLocaleUpperCase('es')
  const coupon = demoCoupons.find((item) => item.code === code)
  if (!coupon) return { valid: false, reason: 'No reconocemos ese código. Revisa que esté escrito correctamente.' }
  if (!coupon.isActive) return { valid: false, reason: 'Este cupón no está disponible por el momento.' }

  const today = now.toISOString().slice(0, 10)
  if (today < coupon.startsAt || today > coupon.endsAt) return { valid: false, reason: 'Este cupón está fuera de su periodo de vigencia.' }
  const usedCount = readUsages().filter((usage) => usage.code === coupon.code).length + coupon.initialUsageCount
  if (coupon.usageLimit !== null && usedCount >= coupon.usageLimit) return { valid: false, reason: 'Este cupón ya alcanzó su límite de usos.' }
  if (Number(purchaseAmount) < coupon.minPurchaseAmount) {
    return { valid: false, reason: `Este cupón requiere una compra mínima de S/ ${coupon.minPurchaseAmount}.` }
  }
  return { valid: true, coupon }
}

export function recordDemoCouponUsage(coupon, order) {
  if (!coupon || typeof localStorage === 'undefined') return
  try {
    const usages = readUsages()
    localStorage.setItem(usageStorageKey, JSON.stringify([
      ...usages,
      { code: coupon.code, order_number: order.order_number, email: order.buyer.email, used_at: order.created_at },
    ]))
  } catch {
    // Checkout can still complete in memory when local storage is unavailable.
  }
}
