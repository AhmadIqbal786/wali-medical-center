const { db } = require("./db");

const DAYS_EN = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
const DAYS_UR = ["اتوار", "پیر", "منگل", "بدھ", "جمعرات", "جمعہ", "ہفتہ"];

function setting(key, locale = "en", fallback = "") {
  const row = db.prepare("SELECT value, value_ur FROM settings WHERE key = ?").get(key);
  if (!row) return fallback;
  if (locale === "ur" && row.value_ur) return row.value_ur;
  return row.value || fallback;
}

function allSettings() {
  return db.prepare("SELECT key, value, value_ur, category, updated_at FROM settings ORDER BY category, key").all();
}

function lines(value) {
  return String(value || "")
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean);
}

function localize(row, locale, englishKey, urduKey) {
  if (locale === "ur") {
    const urdu = row[urduKey];
    if (urdu) return urdu;
  }
  return row[englishKey] || "";
}

function slugify(value) {
  return String(value || "")
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-")
    .replace(/^-|-$/g, "");
}

function uniqueSlug(base, ignoreId) {
  let slug = slugify(base) || "doctor";
  let counter = 2;
  while (true) {
    const row = ignoreId
      ? db.prepare("SELECT id FROM doctors WHERE slug = ? AND id != ?").get(slug, ignoreId)
      : db.prepare("SELECT id FROM doctors WHERE slug = ?").get(slug);
    if (!row) return slug;
    slug = `${slugify(base) || "doctor"}-${counter++}`;
  }
}

function getDoctors(activeOnly = true) {
  const where = activeOnly ? "WHERE is_active = 1" : "";
  return db.prepare(`SELECT * FROM doctors ${where} ORDER BY display_order ASC, created_at ASC`).all();
}

function getDoctorById(id) {
  return db.prepare("SELECT * FROM doctors WHERE id = ?").get(id);
}

function getDoctorBySlug(slug) {
  return db.prepare("SELECT * FROM doctors WHERE slug = ?").get(slug);
}

function getSchedules(doctorId) {
  return db.prepare("SELECT * FROM schedules WHERE doctor_id = ? ORDER BY day_of_week ASC, start_time ASC").all(doctorId);
}

function getAllSchedules() {
  return db.prepare(`SELECT s.*, d.name AS doctor_name, d.specialty AS doctor_specialty
    FROM schedules s JOIN doctors d ON d.id = s.doctor_id
    ORDER BY s.day_of_week ASC, s.start_time ASC, d.display_order ASC`).all();
}

function getServices(activeOnly = true) {
  const where = activeOnly ? "WHERE s.is_active = 1" : "";
  return db.prepare(`SELECT s.*, d.name AS doctor_name, d.name_ur AS doctor_name_ur, d.slug AS doctor_slug
    FROM services s LEFT JOIN doctors d ON d.id = s.doctor_id
    ${where} ORDER BY s.display_order ASC, s.created_at ASC`).all();
}

function getTestimonials(activeOnly = true) {
  const where = activeOnly ? "WHERE is_active = 1" : "";
  return db.prepare(`SELECT * FROM testimonials ${where} ORDER BY display_order ASC, created_at ASC`).all();
}

function getAppointments() {
  return db.prepare(`SELECT a.*, d.name AS doctor_name, d.specialty AS doctor_specialty
    FROM appointments a JOIN doctors d ON d.id = a.doctor_id
    ORDER BY a.created_at DESC`).all();
}

function getMedia() {
  return db.prepare("SELECT * FROM media ORDER BY created_at DESC").all();
}

function getMessages() {
  return db.prepare("SELECT * FROM contact_messages ORDER BY created_at DESC").all();
}

function getStats() {
  const one = (sql, ...params) => db.prepare(sql).get(...params).count;
  return {
    doctors: one("SELECT COUNT(*) AS count FROM doctors WHERE is_active = 1"),
    appointments: one("SELECT COUNT(*) AS count FROM appointments"),
    pending: one("SELECT COUNT(*) AS count FROM appointments WHERE status = 'pending'"),
    confirmed: one("SELECT COUNT(*) AS count FROM appointments WHERE status = 'confirmed'"),
    completed: one("SELECT COUNT(*) AS count FROM appointments WHERE status = 'completed'"),
    services: one("SELECT COUNT(*) AS count FROM services WHERE is_active = 1"),
  };
}

function dayName(day, locale = "en") {
  return locale === "ur" ? DAYS_UR[day] || "" : DAYS_EN[day] || "";
}

function parseTime(value) {
  const match = String(value || "").match(/^(\d{1,2}):(\d{2})$/);
  if (!match) return null;
  const hours = Number(match[1]);
  const minutes = Number(match[2]);
  if (hours > 23 || minutes > 59) return null;
  return hours * 60 + minutes;
}

function timeLabel(value, locale = "en") {
  const minutes = typeof value === "number" ? value : parseTime(value);
  if (minutes === null || minutes === undefined) return String(value || "");
  const hours24 = Math.floor(minutes / 60);
  const mins = String(minutes % 60).padStart(2, "0");
  const suffix = locale === "ur" ? (hours24 >= 12 ? "شام" : "صبح") : (hours24 >= 12 ? "PM" : "AM");
  const hours12 = hours24 % 12 || 12;
  return `${hours12}:${mins} ${suffix}`;
}

function dateFromString(value) {
  const match = String(value || "").match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return null;
  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);
  const date = new Date(year, month - 1, day);
  if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return null;
  return date;
}

function localDateString(value = new Date()) {
  const year = value.getFullYear();
  const month = String(value.getMonth() + 1).padStart(2, "0");
  const day = String(value.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function isValidDate(value) {
  return Boolean(dateFromString(value));
}

function availableSlots(doctorId, date) {
  const parsedDate = dateFromString(date);
  if (!parsedDate) return [];
  const day = parsedDate.getDay();
  const schedules = db.prepare("SELECT * FROM schedules WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1 ORDER BY start_time ASC").all(doctorId, day);
  if (!schedules.length) return [];

  const bookedRows = db.prepare("SELECT time FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('pending', 'confirmed')").all(doctorId, date);
  const booked = new Set(bookedRows.map((row) => row.time));
  const slots = new Set();
  const today = localDateString();
  const nowMinutes = new Date().getHours() * 60 + new Date().getMinutes() + 30;

  for (const schedule of schedules) {
    const start = parseTime(schedule.start_time);
    const end = parseTime(schedule.end_time);
    if (start === null || end === null || end <= start) continue;
    for (let minutes = start; minutes + 30 <= end; minutes += 30) {
      if (date === today && minutes < nowMinutes) continue;
      const value = `${String(Math.floor(minutes / 60)).padStart(2, "0")}:${String(minutes % 60).padStart(2, "0")}`;
      if (!booked.has(value)) slots.add(value);
    }
  }
  return [...slots].sort();
}

function scheduleSummary(doctorId, locale = "en") {
  const schedules = getSchedules(doctorId).filter((item) => item.is_available);
  if (!schedules.length) return locale === "ur" ? "شیڈول جلد اپ ڈیٹ ہوگا" : "Schedule coming soon";
  return schedules.map((item) => {
    const shift = item.shift ? ` (${item.shift})` : "";
    return `${dayName(item.day_of_week, locale)}: ${timeLabel(item.start_time, locale)} – ${timeLabel(item.end_time, locale)}${shift}`;
  });
}

function settingMap(category) {
  const rows = category
    ? db.prepare("SELECT * FROM settings WHERE category = ? ORDER BY key").all(category)
    : allSettings();
  return Object.fromEntries(rows.map((row) => [row.key, row]));
}

module.exports = {
  DAYS_EN,
  DAYS_UR,
  setting,
  allSettings,
  lines,
  localize,
  slugify,
  uniqueSlug,
  getDoctors,
  getDoctorById,
  getDoctorBySlug,
  getSchedules,
  getAllSchedules,
  getServices,
  getTestimonials,
  getAppointments,
  getMedia,
  getMessages,
  getStats,
  dayName,
  parseTime,
  timeLabel,
  isValidDate,
  localDateString,
  dateFromString,
  availableSlots,
  scheduleSummary,
  settingMap,
};
