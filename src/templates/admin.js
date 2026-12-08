const config = require("../config");
const { t: translate } = require("../i18n");
const { escapeHtml } = require("../http");
const { setting, allSettings, getDoctors, getAppointments, getSchedules, getServices, getTestimonials, getMedia, getMessages, getStats, dayName, timeLabel } = require("../data");
const { icon } = require("../ui");

const adminNav = [
  ["/admin", "admin.overview", "home"],
  ["/admin/doctors", "admin.doctors", "user"],
  ["/admin/schedules", "admin.schedules", "calendar"],
  ["/admin/services", "admin.services", "stethoscope"],
  ["/admin/appointments", "admin.appointments", "list"],
  ["/admin/testimonials", "admin.testimonials", "star"],
  ["/admin/content", "admin.content", "fileText"],
  ["/admin/media", "admin.media", "image"],
  ["/admin/messages", "Messages", "mail"],
  ["/admin/settings", "admin.account", "settings"],
];

function csrfInput(csrf) {
  return `<input type="hidden" name="_csrf" value="${escapeHtml(csrf)}">`;
}

function input(name, label, value = "", options = {}) {
  const type = options.type || "text";
  const attrs = options.attrs || "";
  if (type === "textarea") {
    return `<label class="admin-label">${escapeHtml(label)}<textarea name="${name}" rows="${options.rows || 3}" ${attrs}>${escapeHtml(value)}</textarea></label>`;
  }
  if (type === "checkbox") {
    return `<input type="hidden" name="${name}" value="0"><label class="check-field"><input type="checkbox" name="${name}" value="on" ${value ? "checked" : ""}> ${escapeHtml(label)}</label>`;
  }
  if (type === "select") {
    return `<label class="admin-label">${escapeHtml(label)}<select name="${name}" ${attrs}>${options.children || ""}</select></label>`;
  }
  return `<label class="admin-label">${escapeHtml(label)}<input type="${type}" name="${name}" value="${escapeHtml(value)}" ${attrs}></label>`;
}

function uploadField(name, label, value) {
  return `<div class="upload-field" data-upload><span class="admin-label-text">${escapeHtml(label)}</span><div class="upload-preview">${value ? `<img src="${escapeHtml(value)}" alt="Preview">` : `<span>${icon("image", 26)}</span>`}</div><input type="hidden" name="${name}" value="${escapeHtml(value)}" data-upload-input><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-upload-file><small>${icon("upload", 13)} Upload JPG, PNG, WEBP or GIF up to 8 MB</small></div>`;
}

function alertBox(query, t) {
  if (query.get("saved")) return `<div class="alert success">${icon("check", 17)} ${t("admin.saved")}</div>`;
  if (query.get("deleted")) return `<div class="alert success">${icon("check", 17)} ${t("admin.deleted")}</div>`;
  if (query.get("status")) return `<div class="alert success">${icon("check", 17)} ${t("admin.statusUpdate")}</div>`;
  if (query.get("error")) return `<div class="alert error">${escapeHtml(query.get("error"))}</div>`;
  return "";
}

function adminLayout({ title, active, body, admin, csrf, query = new URLSearchParams() }) {
  const t = (key) => translate("en", key);
  const nav = adminNav.map(([href, label, ico]) => `<li><a href="${href}" class="${active === href ? "active" : ""}">${icon(ico, 17)} ${escapeHtml(label.startsWith("admin.") ? t(label) : label)}</a></li>`).join("");
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>${escapeHtml(title)} | Wali Medical Center Admin</title><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css"></head><body class="admin-body"><div class="admin-shell"><aside class="admin-sidebar"><a class="admin-brand" href="/admin"><img src="/images/logo.svg" alt="WMC"><span><strong>Wali Medical Center</strong><small>Admin Dashboard</small></span></a><nav><ul>${nav}</ul></nav><div class="sidebar-bottom"><a href="/" target="_blank" rel="noopener">${icon("external", 16)} ${t("admin.viewSite")}</a><form action="/api/auth/logout" method="post">${csrfInput(csrf)}<button type="submit">${icon("logout", 16)} ${t("admin.signOut")}</button></form></div></aside>
  <div class="admin-main"><header class="admin-topbar"><button class="admin-menu-toggle" type="button" data-admin-toggle aria-label="Menu">${icon("menu", 22)}</button><div><h1>${escapeHtml(title)}</h1><p>${t("admin.welcome")}, ${escapeHtml(admin.name)}</p></div><a class="btn btn-sm btn-outline" href="/" target="_blank" rel="noopener">${icon("external", 15)} ${t("admin.viewSite")}</a></header><main class="admin-content">${alertBox(query, t)}${body}</main></div></div><script src="/admin.js" defer></script></body></html>`;
}

function loginPage({ csrf, error = "" }) {
  const t = (key) => translate("en", key);
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin Login | Wali Medical Center</title><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css"></head><body class="login-body"><div class="login-wrap"><div class="login-brand"><img src="/images/logo.svg" alt="Wali Medical Center"><h1>${t("admin.loginTitle")}</h1><p>${t("admin.loginSubtitle")}</p><div class="login-features"><span>${icon("shield", 16)} Secure session</span><span>${icon("check", 16)} Live website updates</span><span>${icon("globe", 16)} English & Urdu content</span></div></div><div class="login-card">${error ? `<div class="alert error">${escapeHtml(error)}</div>` : ""}<form action="/api/auth/login" method="post">${csrfInput(csrf)}<label class="admin-label">${t("admin.email")}<input type="email" name="email" required autocomplete="username" placeholder="admin@example.com"></label><label class="admin-label">${t("admin.password")}<input type="password" name="password" required autocomplete="current-password" minlength="8"></label><button class="btn btn-primary full btn-lg" type="submit">${t("admin.signIn")} ${icon("arrowRight", 17)}</button></form><a class="text-link center-link" href="/">← Back to website</a></div></div></body></html>`;
}

function overviewPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const stats = getStats();
  const appointments = getAppointments().slice(0, 6);
  const cards = [
    ["admin.totalDoctors", stats.doctors, "user", "/admin/doctors"],
    ["admin.totalAppointments", stats.appointments, "calendar", "/admin/appointments"],
    ["admin.pending", stats.pending, "clock", "/admin/appointments"],
    ["admin.confirmed", stats.confirmed, "check", "/admin/appointments"],
  ];
  const body = `<div class="stats-grid">${cards.map(([label, value, ico, href]) => `<a href="${href}" class="stat-card"><span>${icon(ico, 22)}</span><strong>${value}</strong><small>${t(label)}</small></a>`).join("")}</div>
  <div class="admin-two-col"><section class="admin-panel"><div class="admin-panel-head"><h2>${t("admin.quickStart")}</h2></div><p class="muted">${t("admin.quickStartText")}</p><div class="quick-links"><a href="/admin/doctors">${icon("user", 17)} ${t("admin.addDoctor")}</a><a href="/admin/schedules">${icon("calendar", 17)} ${t("admin.schedules")}</a><a href="/admin/content">${icon("fileText", 17)} ${t("admin.content")}</a><a href="/admin/media">${icon("image", 17)} ${t("admin.media")}</a></div></section>
  <section class="admin-panel"><div class="admin-panel-head"><h2>${t("admin.recentAppointments")}</h2><a href="/admin/appointments">${t("admin.manage")} →</a></div>${appointments.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${t("admin.patient")}</th><th>${t("admin.doctors")}</th><th>${t("admin.date")}</th><th>${t("common.status")}</th></tr></thead><tbody>${appointments.map((item) => `<tr><td>${escapeHtml(item.patient_name)}</td><td>${escapeHtml(item.doctor_name)}</td><td>${escapeHtml(item.date)} ${escapeHtml(item.time)}</td><td><span class="pill pill-${item.status}">${escapeHtml(item.status)}</span></td></tr>`).join("")}</tbody></table></div>` : `<p class="muted">${t("admin.noRecords")}</p>`}</section></div>`;
  return adminLayout({ title: t("admin.overview"), active: "/admin", admin, csrf, query, body });
}

function doctorRow(doctor, csrf, t) {
  return `<tr><td>${escapeHtml(doctor.name)}</td><td>${escapeHtml(doctor.specialty)}</td><td><span class="pill ${doctor.is_active ? "pill-confirmed" : "pill-cancelled"}">${doctor.is_active ? "Active" : "Inactive"}</span></td><td>${escapeHtml(doctor.display_order)}</td><td class="action-cell"><a class="icon-btn" href="/admin/doctors/${encodeURIComponent(doctor.id)}/edit" title="Edit">${icon("edit", 16)}</a><form action="/api/admin/doctors/${encodeURIComponent(doctor.id)}" method="post" data-confirm="${t("admin.confirmDelete")}">${csrfInput(csrf)}<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit" title="Delete">${icon("trash", 16)}</button></form></td></tr>`;
}

function doctorsPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const doctors = getDoctors(false);
  const body = `<div class="admin-panel-head"><h2>${t("admin.doctors")}</h2><a class="btn btn-primary btn-sm" href="/admin/doctors/new">${icon("plus", 15)} ${t("admin.addDoctor")}</a></div><section class="admin-panel">${doctors.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${t("common.name")}</th><th>${t("common.specialty")}</th><th>${t("common.status")}</th><th>Order</th><th>${t("common.actions")}</th></tr></thead><tbody>${doctors.map((doctor) => doctorRow(doctor, csrf, t)).join("")}</tbody></table></div>` : `<p class="muted">${t("admin.noRecords")}</p>`}</section>`;
  return adminLayout({ title: t("admin.doctors"), active: "/admin/doctors", admin, csrf, query, body });
}

function doctorFormPage({ admin, csrf, query, doctor = null }) {
  const t = (key) => translate("en", key);
  const d = doctor || {};
  const action = doctor ? `/api/admin/doctors/${encodeURIComponent(doctor.id)}` : "/api/admin/doctors";
  const body = `<div class="admin-panel-head"><h2>${doctor ? t("admin.editDoctor") : t("admin.addDoctor")}</h2><a class="btn btn-sm btn-outline" href="/admin/doctors">← ${t("common.back")}</a></div>
  <form class="admin-form" action="${action}" method="post">${csrfInput(csrf)}${doctor ? `<input type="hidden" name="_method" value="PUT">` : ""}
  <section class="admin-panel"><h3>Basic Information</h3><div class="admin-grid two">${input("name", "Full name (English)", d.name, { attrs: "required" })}${input("name_ur", "Full name (Urdu)", d.name_ur)}${input("specialty", "Specialty (English)", d.specialty, { attrs: "required" })}${input("specialty_ur", "Specialty (Urdu)", d.specialty_ur)}${input("phone", "Phone number", d.phone)}${input("email", "Email", d.email, { type: "email" })}${input("display_order", "Display order", d.display_order ?? 0, { type: "number", attrs: 'min="0"' })}<div class="check-group">${input("is_active", "Active on website", !doctor || d.is_active, { type: "checkbox" })}</div></div></section>
  <section class="admin-panel"><h3>${t("admin.profilePhoto")}</h3>${uploadField("photo_url", t("admin.profilePhoto"), d.photo_url)}</section>
  <section class="admin-panel"><h3>Professional Details</h3><div class="admin-grid two">${input("qualifications", "Qualifications (English)", d.qualifications)}${input("qualifications_ur", "Qualifications (Urdu)", d.qualifications_ur)}${input("experience", "Experience (English)", d.experience)}${input("experience_ur", "Experience (Urdu)", d.experience_ur)}${input("short_intro", "Short introduction (English)", d.short_intro, { type: "textarea", rows: 3 })}${input("short_intro_ur", "Short introduction (Urdu)", d.short_intro_ur, { type: "textarea", rows: 3 })}${input("biography", "Detailed biography (English)", d.biography, { type: "textarea", rows: 6 })}${input("biography_ur", "Detailed biography (Urdu)", d.biography_ur, { type: "textarea", rows: 6 })}${input("services", "Services — one per line (English)", d.services, { type: "textarea", rows: 5 })}${input("services_ur", "Services — one per line (Urdu)", d.services_ur, { type: "textarea", rows: 5 })}</div><p class="form-note">Leave professional fields empty to display “Information coming soon”. Do not add unverified credentials.</p></section>
  <div class="form-actions"><button class="btn btn-primary" type="submit">${t("common.save")}</button><a class="btn btn-outline" href="/admin/doctors">${t("common.cancel")}</a></div></form>`;
  return adminLayout({ title: doctor ? t("admin.editDoctor") : t("admin.addDoctor"), active: "/admin/doctors", admin, csrf, query, body });
}

function dayOptions(selected) {
  return Array.from({ length: 7 }, (_, index) => `<option value="${index}"${Number(selected) === index ? " selected" : ""}>${dayName(index, "en")}</option>`).join("");
}

function doctorOptions(selected) {
  return getDoctors(false).map((doctor) => `<option value="${doctor.id}"${doctor.id === selected ? " selected" : ""}>${escapeHtml(doctor.name)}</option>`).join("");
}

function scheduleFormFields(prefix, item = {}, csrf) {
  return `${csrfInput(csrf)}<label class="admin-label">Doctor<select name="doctor_id" required>${doctorOptions(item.doctor_id)}</select></label>${input("day_of_week", "Day", item.day_of_week ?? 0, { type: "select", children: dayOptions(item.day_of_week) })}${input("start_time", "Start time", item.start_time || "09:00", { type: "time", attrs: "required" })}${input("end_time", "End time", item.end_time || "17:00", { type: "time", attrs: "required" })}${input("shift", "Shift label", item.shift || "")}${input("is_available", "Available for booking", item.is_available === undefined ? true : Boolean(item.is_available), { type: "checkbox" })}`;
}

function schedulesPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const schedules = require("../data").getAllSchedules();
  const body = `<div class="admin-panel-head"><h2>${t("admin.schedules")}</h2></div><section class="admin-panel"><form class="admin-form inline-form" action="/api/admin/schedules" method="post"><h3>${t("admin.addSchedule")}</h3><div class="admin-grid six">${scheduleFormFields("new", {}, csrf)}</div><button class="btn btn-primary btn-sm" type="submit">${icon("plus", 15)} ${t("admin.addSchedule")}</button></form></section>
  <section class="admin-panel"><h3>All Schedules</h3>${schedules.length ? `<div class="schedule-list">${schedules.map((item) => `<details class="schedule-item"><summary><strong>${escapeHtml(item.doctor_name)}</strong><span>${dayName(item.day_of_week)} · ${timeLabel(item.start_time)} – ${timeLabel(item.end_time)}</span><span class="pill ${item.is_available ? "pill-confirmed" : "pill-cancelled"}">${item.is_available ? "Available" : "Closed"}</span></summary><form class="admin-form" action="/api/admin/schedules/${encodeURIComponent(item.id)}" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT"><div class="admin-grid six">${input("doctor_id", "Doctor", item.doctor_id, { type: "select", children: doctorOptions(item.doctor_id) })}${input("day_of_week", "Day", item.day_of_week, { type: "select", children: dayOptions(item.day_of_week) })}${input("start_time", "Start", item.start_time, { type: "time" })}${input("end_time", "End", item.end_time, { type: "time" })}${input("shift", "Shift", item.shift || "")}${input("is_available", "Available", Boolean(item.is_available), { type: "checkbox" })}</div><div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">${t("common.save")}</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/schedules/${encodeURIComponent(item.id)}" formmethod="post" name="_method" value="DELETE" data-confirm="${t("admin.confirmDelete")}">${t("common.delete")}</button></div></form></details>`).join("")}</div>` : `<p class="muted">${t("admin.noRecords")}</p>`}</section>`;
  return adminLayout({ title: t("admin.schedules"), active: "/admin/schedules", admin, csrf, query, body });
}

function servicesPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const services = getServices(false);
  const body = `<section class="admin-panel"><form class="admin-form" action="/api/admin/services" method="post"><h3>${t("admin.addService")}</h3>${csrfInput(csrf)}<div class="admin-grid two">${input("title", "Title (English)", "", { attrs: "required" })}${input("title_ur", "Title (Urdu)", "")}${input("description", "Description (English)", "", { type: "textarea", rows: 3, attrs: "required" })}${input("description_ur", "Description (Urdu)", "", { type: "textarea", rows: 3 })}${input("icon", "Icon", "stethoscope", { type: "select", children: require("../ui").iconOptions("stethoscope") })}${input("doctor_id", "Linked doctor", "", { type: "select", children: `<option value="">None</option>${doctorOptions("")}` })}${input("display_order", "Display order", 0, { type: "number" })}${input("is_active", "Active", true, { type: "checkbox" })}</div><button class="btn btn-primary btn-sm" type="submit">${icon("plus", 15)} ${t("admin.addService")}</button></form></section>
  <section class="admin-panel"><h3>All Services</h3>${services.length ? `<div class="schedule-list">${services.map((service) => `<details class="schedule-item"><summary><strong>${escapeHtml(service.title)}</strong><span>${escapeHtml(service.doctor_name || "General")}</span><span class="pill ${service.is_active ? "pill-confirmed" : "pill-cancelled"}">${service.is_active ? "Active" : "Inactive"}</span></summary><form class="admin-form" action="/api/admin/services/${encodeURIComponent(service.id)}" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT"><div class="admin-grid two">${input("title", "Title (English)", service.title, { attrs: "required" })}${input("title_ur", "Title (Urdu)", service.title_ur || "")}${input("description", "Description (English)", service.description, { type: "textarea", rows: 3 })}${input("description_ur", "Description (Urdu)", service.description_ur || "", { type: "textarea", rows: 3 })}${input("icon", "Icon", service.icon, { type: "select", children: require("../ui").iconOptions(service.icon) })}${input("doctor_id", "Linked doctor", service.doctor_id || "", { type: "select", children: `<option value="">None</option>${doctorOptions(service.doctor_id)}` })}${input("display_order", "Display order", service.display_order, { type: "number" })}${input("is_active", "Active", Boolean(service.is_active), { type: "checkbox" })}</div><div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">${t("common.save")}</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/services/${encodeURIComponent(service.id)}" formmethod="post" name="_method" value="DELETE" data-confirm="${t("admin.confirmDelete")}">${t("common.delete")}</button></div></form></details>`).join("")}</div>` : `<p class="muted">${t("admin.noRecords")}</p>`}</section>`;
  return adminLayout({ title: t("admin.services"), active: "/admin/services", admin, csrf, query, body });
}

function appointmentsPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const appointments = getAppointments();
  const rows = appointments.map((item) => `<tr><td><strong>${escapeHtml(item.patient_name)}</strong><br><small>${escapeHtml(item.phone)}</small></td><td>${escapeHtml(item.doctor_name)}</td><td>${escapeHtml(item.date)}<br><small>${escapeHtml(timeLabel(item.time))}</small></td><td>${escapeHtml(item.age)} · ${escapeHtml(item.gender)}</td><td><span class="muted small">${escapeHtml(item.reason)}</span></td><td><span class="pill pill-${item.status}">${escapeHtml(item.status)}</span></td><td><form class="status-form" action="/api/admin/appointments/${encodeURIComponent(item.id)}" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT"><select name="status"><option${item.status === "pending" ? " selected" : ""}>pending</option><option${item.status === "confirmed" ? " selected" : ""}>confirmed</option><option${item.status === "completed" ? " selected" : ""}>completed</option><option${item.status === "cancelled" ? " selected" : ""}>cancelled</option></select><button class="btn btn-xs btn-primary" type="submit">Save</button></form><form action="/api/admin/appointments/${encodeURIComponent(item.id)}" method="post" data-confirm="Delete this appointment?">${csrfInput(csrf)}<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">${icon("trash", 15)}</button></form></td></tr>`).join("");
  const body = `<section class="admin-panel"><div class="admin-panel-head"><h2>${t("admin.appointments")}</h2><span class="muted">${appointments.length} records</span></div>${appointments.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${t("admin.patient")}</th><th>${t("admin.doctors")}</th><th>${t("admin.date")}</th><th>Age / Gender</th><th>${t("admin.reason")}</th><th>${t("common.status")}</th><th>${t("common.actions")}</th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="muted">${t("admin.noRecords")}</p>`}<p class="form-note">Appointment requests are private and never displayed on public pages.</p></section>`;
  return adminLayout({ title: t("admin.appointments"), active: "/admin/appointments", admin, csrf, query, body });
}

function testimonialFields(prefix, item = {}) {
  return `<div class="admin-grid two">${input(`${prefix}patient_name`, "Patient name (English)", item.patient_name || "", { attrs: "required" })}${input(`${prefix}patient_name_ur`, "Patient name (Urdu)", item.patient_name_ur || "")}${input(`${prefix}message`, "Testimonial (English)", item.message || "", { type: "textarea", rows: 3, attrs: "required" })}${input(`${prefix}message_ur`, "Testimonial (Urdu)", item.message_ur || "", { type: "textarea", rows: 3 })}${input(`${prefix}rating`, "Rating", item.rating || 5, { type: "number", attrs: 'min="1" max="5"' })}${input(`${prefix}display_order`, "Display order", item.display_order || 0, { type: "number" })}${input(`${prefix}is_active`, "Active", item.is_active === undefined ? true : Boolean(item.is_active), { type: "checkbox" })}</div>`;
}

function testimonialsPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const testimonials = getTestimonials(false);
  const body = `<section class="admin-panel"><form class="admin-form" action="/api/admin/testimonials" method="post"><h3>${t("admin.addTestimonial")}</h3>${csrfInput(csrf)}${testimonialFields("")}<button class="btn btn-primary btn-sm" type="submit">${icon("plus", 15)} ${t("admin.addTestimonial")}</button></form></section>
  <section class="admin-panel"><h3>All Testimonials</h3>${testimonials.length ? `<div class="schedule-list">${testimonials.map((item) => `<details class="schedule-item"><summary><strong>${escapeHtml(item.patient_name)}</strong><span>${"★".repeat(item.rating)}</span><span class="pill ${item.is_active ? "pill-confirmed" : "pill-cancelled"}">${item.is_active ? "Active" : "Inactive"}</span></summary><form class="admin-form" action="/api/admin/testimonials/${encodeURIComponent(item.id)}" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT">${testimonialFields("", item)}<div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">${t("common.save")}</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/testimonials/${encodeURIComponent(item.id)}" formmethod="post" name="_method" value="DELETE" data-confirm="${t("admin.confirmDelete")}">${t("common.delete")}</button></div></form></details>`).join("")}</div>` : `<p class="muted">${t("admin.noRecords")}</p>`}</section>`;
  return adminLayout({ title: t("admin.testimonials"), active: "/admin/testimonials", admin, csrf, query, body });
}

const contentGroups = [
  ["general", "admin.generalContent", [["hospitalName", "Hospital name"], ["siteTagline", "Tagline"], ["logoUrl", "Website logo", "image"], ["openingHours", "Opening hours", "textarea"], ["emergencyPhone", "Emergency phone"], ["phone", "Phone number"], ["whatsapp", "WhatsApp number"], ["email", "Gmail address", "email"], ["facebook", "Facebook page URL", "url"], ["tiktok", "TikTok account URL", "url"], ["address", "Address"], ["mapsUrl", "Google Maps link", "url"], ["mapEmbedUrl", "Google Maps embed URL", "url"]]],
  ["home", "admin.homeContent", [["heroTitle", "Hero title"], ["heroDescription", "Hero description", "textarea"], ["heroImage", "Hero image", "image"], ["welcomeTitle", "Welcome title"], ["welcomeText", "Welcome text", "textarea"], ["statPatients", "Patient stat"], ["statDoctors", "Doctor stat"], ["statServices", "Service stat"], ["statYears", "Experience label"], ["whyUs", "Why patients choose us — one per line", "textarea"]]],
  ["about", "admin.aboutContent", [["aboutIntro", "Introduction", "textarea"], ["mission", "Mission", "textarea"], ["vision", "Vision", "textarea"], ["values", "Values — one per line", "textarea"], ["facilities", "Facilities — one per line", "textarea"], ["qualityMessage", "Quality message", "textarea"], ["aboutImage", "About image", "image"]]],
  ["lab", "admin.labContent", [["labIntro", "Laboratory introduction", "textarea"], ["labImage", "Laboratory image", "image"], ["labServices", "Lab services — one per line", "textarea"], ["labTests", "Lab tests — one per line", "textarea"], ["labTimings", "Lab timings", "textarea"], ["labTechnician", "Lab technician name"]]],
  ["pharmacy", "admin.pharmacyContent", [["pharmacyIntro", "Pharmacy introduction", "textarea"], ["pharmacyImage", "Pharmacy image", "image"], ["pharmacyServices", "Pharmacy services — one per line", "textarea"], ["pharmacyHours", "Pharmacy hours", "textarea"], ["pharmacist", "Pharmacist name"]]],
  ["footer", "admin.contactContent", [["footerText", "Footer text", "textarea"], ["footerNote", "Footer note", "textarea"], ["appointmentNote", "Appointment page note", "textarea"]]],
  ["seo", "admin.seoContent", [["seoTitle", "SEO title"], ["seoDescription", "SEO description", "textarea"]]],
];

function contentPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const rows = Object.fromEntries(allSettings().map((row) => [row.key, row]));
  const jump = `<div class="content-jump">${contentGroups.map(([id, label]) => `<a href="#group-${id}">${t(label)}</a>`).join("")}</div>`;
  const groups = contentGroups.map(([id, label, fields]) => {
    const formFields = fields.map(([key, fieldLabel, type]) => {
      const row = rows[key] || { value: "", value_ur: "" };
      if (type === "image") return `<div class="admin-grid full">${uploadField(key, fieldLabel, row.value)}</div>`;
      if (["logoUrl"].includes(key)) return "";
      return `<div class="admin-grid two">${input(key, `${fieldLabel} — English`, row.value, { type: type || "text", rows: 3 })}${input(`${key}_ur`, `${fieldLabel} — Urdu`, row.value_ur || "", { type: type || "text", rows: 3 })}</div>`;
    }).join("");
    return `<section class="admin-panel" id="group-${id}"><form class="admin-form" action="/api/admin/settings" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT"><input type="hidden" name="group" value="${id}"><div class="admin-panel-head"><h2>${t(label)}</h2><button class="btn btn-sm btn-primary" type="submit">${t("admin.saveAll")}</button></div>${formFields}<div class="form-actions"><button class="btn btn-primary" type="submit">${t("common.save")}</button></div></form></section>`;
  }).join("");
  return adminLayout({ title: t("admin.content"), active: "/admin/content", admin, csrf, query, body: jump + groups });
}

function mediaPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const media = getMedia();
  const body = `<section class="admin-panel"><h3>Upload Image</h3><form class="admin-form inline-form" data-media-upload>${csrfInput(csrf)}${uploadField("file", "Choose image", "")}<button class="btn btn-primary btn-sm" type="submit">${icon("upload", 15)} ${t("admin.uploadImage")}</button></form><div id="uploadResult" class="form-message"></div></section>
  <section class="admin-panel"><div class="admin-panel-head"><h2>${t("admin.media")}</h2><span class="muted">${media.length} files</span></div>${media.length ? `<div class="media-grid">${media.map((item) => `<div class="media-item"><img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.name)}"><div><strong>${escapeHtml(item.name)}</strong><small>${Math.ceil(item.size / 1024)} KB</small></div><div class="media-actions"><button type="button" class="btn btn-xs btn-outline" data-copy="${escapeHtml(item.url)}">Copy URL</button><form action="/api/admin/media/${encodeURIComponent(item.id)}" method="post" data-confirm="${t("admin.confirmDelete")}">${csrfInput(csrf)}<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">${icon("trash", 15)}</button></form></div></div>`).join("")}</div>` : `<p class="muted">${t("admin.noImage")}</p>`}</section>`;
  return adminLayout({ title: t("admin.media"), active: "/admin/media", admin, csrf, query, body });
}

function messagesPage({ admin, csrf, query }) {
  const messages = getMessages();
  const unread = messages.filter((item) => !item.is_read).length;
  const body = `<section class="admin-panel"><div class="admin-panel-head"><h2>Contact Messages</h2><span class="muted">${messages.length} messages · ${unread} unread</span></div>${messages.length ? `<div class="message-list">${messages.map((item) => `<article class="message-card"><div><strong>${escapeHtml(item.name)}</strong><span>${escapeHtml(item.phone)}${item.email ? ` · ${escapeHtml(item.email)}` : ""}</span><small>${escapeHtml(new Date(item.created_at).toLocaleString())}</small></div><p>${escapeHtml(item.message)}</p><div class="message-actions"><span class="pill ${item.is_read ? "pill-confirmed" : "pill-pending"}">${item.is_read ? "Read" : "Unread"}</span>${item.is_read ? "" : `<form action="/api/admin/messages/${encodeURIComponent(item.id)}" method="post">${csrfInput(csrf)}<input type="hidden" name="_method" value="PUT"><input type="hidden" name="is_read" value="1"><button class="btn btn-xs btn-outline" type="submit">Mark read</button></form>`}<form action="/api/admin/messages/${encodeURIComponent(item.id)}" method="post" data-confirm="Delete this message?">${csrfInput(csrf)}<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">${icon("trash", 15)}</button></form></div></article>`).join("")}</div>` : `<p class="muted">No messages yet.</p>`}</section>`;
  return adminLayout({ title: "Contact Messages", active: "/admin/messages", admin, csrf, query, body });
}

function settingsPage({ admin, csrf, query }) {
  const t = (key) => translate("en", key);
  const body = `<div class="admin-two-col"><section class="admin-panel"><h3>Admin Account</h3><div class="account-info"><div><span>Name</span><strong>${escapeHtml(admin.name)}</strong></div><div><span>Email</span><strong>${escapeHtml(admin.email)}</strong></div></div></section>
  <section class="admin-panel"><h3>${t("admin.passwordChange")}</h3><form class="admin-form" action="/api/auth/password" method="post">${csrfInput(csrf)}${input("currentPassword", t("admin.currentPassword"), "", { type: "password", attrs: "required" })}${input("newPassword", t("admin.newPassword"), "", { type: "password", attrs: 'required minlength="10"' })}${input("confirmPassword", t("admin.confirmPassword"), "", { type: "password", attrs: "required" })}<button class="btn btn-primary" type="submit">${t("common.save")}</button></form></section></div>
  <section class="admin-panel"><h3>Deployment</h3><p class="muted">Server URL: <code>${escapeHtml(config.siteUrl)}</code></p><p class="form-note">For production, set SITE_URL, ADMIN_EMAIL and ADMIN_PASSWORD in your .env file and run the app behind HTTPS. All content edits save directly to the database.</p></section>`;
  return adminLayout({ title: t("admin.account"), active: "/admin/settings", admin, csrf, query, body });
}

module.exports = {
  loginPage,
  overviewPage,
  doctorsPage,
  doctorFormPage,
  schedulesPage,
  servicesPage,
  appointmentsPage,
  testimonialsPage,
  contentPage,
  mediaPage,
  messagesPage,
  settingsPage,
};
