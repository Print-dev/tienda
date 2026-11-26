const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/
const onlyDigits = /^\d+$/

export function validateEmail(email) {
  const value = String(email ?? '').trim()
  if (!value) return 'Ingresa tu correo electrónico.'
  if (!emailPattern.test(value)) return 'Escribe un correo válido, por ejemplo nombre@correo.com.'
  return ''
}

export function validateDocument(type, number) {
  const value = String(number ?? '').trim()
  const expected = type === 'RUC' ? 11 : 8
  return onlyDigits.test(value) && value.length === expected
    ? ''
    : `El ${type} debe tener ${expected} dígitos.`
}

export function validatePhone(phone) {
  return /^9\d{8}$/.test(String(phone ?? '').trim())
    ? ''
    : 'Usa un celular peruano de 9 dígitos que empiece con 9.'
}

export function passwordStrength(password) {
  const value = String(password ?? '')
  const checks = [value.length >= 8, /[A-ZÁÉÍÓÚÑ]/.test(value), /[a-záéíóúñ]/.test(value), /\d/.test(value), /[^A-Za-zÁÉÍÓÚÑáéíóúñ0-9]/.test(value)]
  const score = checks.filter(Boolean).length
  return { score, label: score < 2 ? 'Básica' : score < 4 ? 'Media' : 'Fuerte' }
}

export function validateRegistration(form, emailInUse = false) {
  const errors = {}
  if (!String(form.firstName ?? '').trim()) errors.firstName = 'Ingresa tus nombres.'
  if (!String(form.lastName ?? '').trim()) errors.lastName = 'Ingresa tus apellidos.'
  const emailError = validateEmail(form.email)
  if (emailError) errors.email = emailError
  else if (emailInUse) errors.email = 'Ya existe una cuenta con este correo.'
  const documentError = validateDocument(form.documentType, form.documentNumber)
  if (documentError) errors.documentNumber = documentError
  if (validatePhone(form.phone)) errors.phone = validatePhone(form.phone)
  if (String(form.password ?? '').length < 8) errors.password = 'Usa al menos 8 caracteres.'
  if (form.password !== form.passwordConfirmation) errors.passwordConfirmation = 'Las contraseñas no coinciden.'
  if (!form.acceptTerms) errors.acceptTerms = 'Acepta los términos para crear tu cuenta.'
  return errors
}

export function validateProfile(form, emailInUse = false) {
  const errors = {}
  if (!String(form.firstName ?? '').trim()) errors.firstName = 'Ingresa tus nombres.'
  if (!String(form.lastName ?? '').trim()) errors.lastName = 'Ingresa tus apellidos.'
  const emailError = validateEmail(form.email)
  if (emailError) errors.email = emailError
  else if (emailInUse) errors.email = 'Ese correo ya está asociado a otra cuenta.'
  const documentError = validateDocument(form.documentType, form.documentNumber)
  if (documentError) errors.documentNumber = documentError
  if (validatePhone(form.phone)) errors.phone = validatePhone(form.phone)
  return errors
}

export function validateAddress(form) {
  const errors = {}
  for (const key of ['label', 'recipient', 'phone', 'department', 'province', 'district', 'address']) {
    if (!String(form[key] ?? '').trim()) errors[key] = key === 'phone' ? 'Ingresa un celular de contacto.' : 'Completa este campo.'
  }
  if (form.phone && validatePhone(form.phone)) errors.phone = validatePhone(form.phone)
  return errors
}
