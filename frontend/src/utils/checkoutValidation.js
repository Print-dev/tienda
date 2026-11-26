const required = (value) => String(value ?? '').trim().length > 0
const digits = (value) => /^\d+$/.test(String(value ?? '').trim())

export function validateCheckout({ buyer, billing, address, shippingMethod, paymentMethod, cartCount, couponError }) {
  const errors = { buyer: {}, billing: {}, address: {}, general: {} }

  if (!required(buyer.firstName)) errors.buyer.firstName = 'Ingresa tus nombres.'
  if (!required(buyer.lastName)) errors.buyer.lastName = 'Ingresa tus apellidos.'
  if (!required(buyer.documentNumber)) errors.buyer.documentNumber = 'Ingresa tu número de documento.'
  else if (buyer.documentType === 'DNI' && (!digits(buyer.documentNumber) || buyer.documentNumber.length !== 8)) errors.buyer.documentNumber = 'El DNI debe tener 8 dígitos.'
  else if (buyer.documentType === 'RUC' && (!digits(buyer.documentNumber) || buyer.documentNumber.length !== 11)) errors.buyer.documentNumber = 'El RUC debe tener 11 dígitos.'
  if (!required(buyer.email)) errors.buyer.email = 'Ingresa tu correo electrónico.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(buyer.email.trim())) errors.buyer.email = 'Escribe un correo válido, por ejemplo nombre@correo.com.'
  if (!required(buyer.phone)) errors.buyer.phone = 'Ingresa tu número de celular.'
  else if (!/^9\d{8}$/.test(String(buyer.phone).trim())) errors.buyer.phone = 'Usa un celular peruano de 9 dígitos que empiece con 9.'

  if (billing.invoiceType === 'boleta') {
    if (!required(billing.firstName)) errors.billing.firstName = 'Ingresa los nombres para la boleta.'
    if (!required(billing.lastName)) errors.billing.lastName = 'Ingresa los apellidos para la boleta.'
    if (!required(billing.dni)) errors.billing.dni = 'Ingresa el DNI para la boleta.'
    else if (!digits(billing.dni) || String(billing.dni).length !== 8) errors.billing.dni = 'El DNI debe tener 8 dígitos.'
  } else {
    if (!required(billing.ruc)) errors.billing.ruc = 'Ingresa el RUC de la empresa.'
    else if (!digits(billing.ruc) || String(billing.ruc).length !== 11) errors.billing.ruc = 'El RUC debe tener 11 dígitos.'
    if (!required(billing.businessName)) errors.billing.businessName = 'Ingresa la razón social.'
    if (!required(billing.fiscalAddress)) errors.billing.fiscalAddress = 'Ingresa la dirección fiscal.'
  }

  for (const key of ['department', 'province', 'district', 'address']) {
    if (!required(address[key])) errors.address[key] = key === 'address' ? 'Ingresa la dirección de entrega.' : 'Selecciona una opción.'
  }

  if (!shippingMethod) errors.general.shippingMethod = 'Selecciona un método de envío.'
  if (!paymentMethod) errors.general.paymentMethod = 'Selecciona un método de pago.'
  if (!cartCount) errors.general.cart = 'Agrega al menos un producto antes de confirmar tu compra.'
  if (couponError) errors.general.coupon = couponError

  const hasErrors = Object.values(errors).some((group) => Object.keys(group).length > 0)
  return { errors, valid: !hasErrors }
}
