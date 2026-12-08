const config = require("../config");
const { t: translate } = require("../i18n");
const { escapeHtml } = require("../http");
const { setting, lines, localize, dayName, timeLabel, scheduleSummary, localDateString } = require("../data");
const { icon, img, stars } = require("../ui");

const navItems = [
  ["/", "nav.home"],
  ["/about", "nav.about"],
  ["/doctors", "nav.doctors"],
  ["/doctor-timings", "nav.timings"],
  ["/services", "nav.services"],
  ["/laboratory", "nav.lab"],
  ["/pharmacy", "nav.pharmacy"],
  ["/appointment", "nav.appointment"],
  ["/contact", "nav.contact"],
];

function digits(value) {
  return String(value || "").replace(/[^\d+]/g, "");
}

function switchPath(value) {
  const url = new URL(String(value || "/"), "http://localhost");
  url.searchParams.delete("lang");
  const search = url.searchParams.toString();
  return `${url.pathname}${search ? `?${search}` : ""}`;
}

function linkOrFallback(value, fallback = "#") {
  const text = String(value || "").trim();
  if (!text) return fallback;
  if (/^https?:\/\//i.test(text) || text.startsWith("/") || text.startsWith("mailto:") || text.startsWith("tel:")) return text;
  return `https://${text}`;
}

function phoneHref(value) {
  return value ? `tel:${digits(value)}` : "/contact";
}

function whatsappHref(value) {
  if (!value) return "";
  if (/^https?:\/\//i.test(value)) return value;
  return `https://wa.me/${digits(value)}`;
}

function s(key, locale) {
  return setting(key, locale);
}

function text(value, locale, key) {
  const result = localize(value, locale, key, `${key}_ur`);
  return isPlaceholder(result, locale) ? translate(locale, "common.comingSoon") : result;
}

function isPlaceholder(value, locale) {
  const normalized = String(value || "").trim();
  return !normalized || normalized === "Information coming soon" || normalized === translate(locale, "common.comingSoon");
}

function pageHero(title, subtitle, locale) {
  return `<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="/">${translate(locale, "nav.home")}</a><span>/</span><span>${escapeHtml(title)}</span></div><h1>${escapeHtml(title)}</h1><p>${escapeHtml(subtitle)}</p></div></section>`;
}

function sectionHead(eyebrow, title, subtitle, center = false) {
  return `<div class="section-head${center ? " center" : ""}"><span class="eyebrow">${escapeHtml(eyebrow)}</span><h2>${escapeHtml(title)}</h2>${subtitle ? `<p>${escapeHtml(subtitle)}</p>` : ""}</div>`;
}

function doctorCard(doctor, locale, t) {
  const name = localize(doctor, locale, "name", "name_ur") || doctor.name;
  const specialty = localize(doctor, locale, "specialty", "specialty_ur") || doctor.specialty;
  const intro = localize(doctor, locale, "short_intro", "short_intro_ur");
  return `<article class="doctor-card">
    <div class="doctor-photo">${img(doctor.photo_url, name, "doctor-photo-img")}<span class="doctor-badge">${escapeHtml(specialty)}</span></div>
    <div class="doctor-card-body">
      <h3><a href="/doctors/${encodeURIComponent(doctor.slug)}">${escapeHtml(name)}</a></h3>
      <p class="doctor-specialty">${escapeHtml(specialty)}</p>
      <p class="muted small">${escapeHtml(isPlaceholder(intro, locale) ? t("common.comingSoon") : intro)}</p>
      <div class="doctor-card-actions"><a class="btn btn-primary btn-sm" href="/doctors/${encodeURIComponent(doctor.slug)}">${t("common.viewProfile")}</a><a class="btn btn-ghost btn-sm" href="/appointment?doctor=${encodeURIComponent(doctor.slug)}">${t("common.book")}</a></div>
    </div>
  </article>`;
}

function serviceCard(service, locale, t, compact = false) {
  const title = localize(service, locale, "title", "title_ur");
  const description = localize(service, locale, "description", "description_ur");
  const doctorName = service.doctor_name ? localize(service, locale, "doctor_name", "doctor_name_ur") || service.doctor_name : "";
  return `<article class="service-card${compact ? " compact" : ""}">
    <div class="service-icon">${icon(service.icon || "stethoscope", 26)}</div>
    <h3>${escapeHtml(title)}</h3>
    <p class="muted">${escapeHtml(isPlaceholder(description, locale) ? t("common.comingSoon") : description)}</p>
    ${doctorName ? `<div class="service-doctor">${icon("user", 15)} ${escapeHtml(t("services.linkedDoctor"))}: <strong>${escapeHtml(doctorName)}</strong></div>` : ""}
  </article>`;
}

function infoList(items, className = "") {
  return `<ul class="check-list ${className}">${items.map((item) => `<li>${icon("check", 16)}<span>${escapeHtml(item)}</span></li>`).join("")}</ul>`;
}

function mapBlock(locale, t) {
  const embed = s("mapEmbedUrl", locale);
  const address = s("address", locale);
  const maps = s("mapsUrl", locale);
  const mapContent = embed
    ? `<iframe class="map-frame" src="${escapeHtml(embed)}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="${escapeHtml(t("contact.mapTitle"))}"></iframe>`
    : `<div class="map-placeholder"><div class="map-pin-large">${icon("mapPin", 48)}</div><strong>${escapeHtml(s("hospitalName", locale))}</strong><p>${escapeHtml(address)}</p></div>`;
  return `<div class="map-block">${mapContent}${maps ? `<a class="btn btn-primary" href="${escapeHtml(linkOrFallback(maps))}" target="_blank" rel="noopener">${icon("mapPin", 16)} ${t("common.directions")}</a>` : ""}</div>`;
}

function contactStrip(locale, t) {
  const phone = s("phone", locale);
  const whatsapp = s("whatsapp", locale);
  return `<section class="contact-strip"><div class="container contact-strip-inner"><div><span class="eyebrow light">${escapeHtml(s("siteTagline", locale))}</span><h2>${escapeHtml(t("home.appointmentCtaTitle"))}</h2><p>${escapeHtml(t("home.appointmentCtaText"))}</p></div><div class="contact-strip-actions"><a class="btn btn-white" href="/appointment">${icon("calendar", 18)} ${t("common.book")}</a>${whatsapp ? `<a class="btn btn-outline-light" href="${escapeHtml(whatsappHref(whatsapp))}" target="_blank" rel="noopener">${icon("whatsapp", 18)} ${t("contact.whatsapp")}</a>` : ""}${phone ? `<a class="btn btn-outline-light" href="${escapeHtml(phoneHref(phone))}">${icon("phone", 18)} ${t("common.call")}</a>` : ""}</div></div></section>`;
}

function footer(locale, t, csrf, path) {
  const phone = s("phone", locale);
  const whatsapp = s("whatsapp", locale);
  const email = s("email", locale);
  const facebook = s("facebook", locale);
  const tiktok = s("tiktok", locale);
  const maps = s("mapsUrl", locale);
  return `<footer class="site-footer"><div class="container footer-grid">
    <div class="footer-about"><a href="/" class="footer-logo"><img src="${escapeHtml(s("logoUrl", locale) || "/images/logo.svg")}" alt="Wali Medical Center"></a><p>${escapeHtml(s("footerText", locale))}</p><div class="footer-badges"><span>${icon("shield", 15)} ${t("footer.privacy")}</span></div></div>
    <div><h4>${t("footer.quickLinks")}</h4><ul class="footer-links">${navItems.slice(0, 8).map(([href, key]) => `<li><a href="${href}">${t(key)}</a></li>`).join("")}</ul></div>
    <div><h4>${t("footer.contact")}</h4><ul class="footer-contact">
      <li>${icon("mapPin", 16)}<span>${escapeHtml(s("address", locale))}</span></li>
      <li>${icon("phone", 16)}<a href="${escapeHtml(phoneHref(phone))}">${escapeHtml(phone || t("contact.noPhone"))}</a></li>
      ${whatsapp ? `<li>${icon("whatsapp", 16)}<a href="${escapeHtml(whatsappHref(whatsapp))}" target="_blank" rel="noopener">${escapeHtml(whatsapp)}</a></li>` : ""}
      ${email ? `<li>${icon("mail", 16)}<a href="mailto:${escapeHtml(email)}">${escapeHtml(email)}</a></li>` : ""}
      ${maps ? `<li>${icon("external", 16)}<a href="${escapeHtml(linkOrFallback(maps))}" target="_blank" rel="noopener">${t("common.directions")}</a></li>` : ""}
    </ul></div>
    <div><h4>${t("footer.follow")}</h4><div class="social-links">
      ${facebook ? `<a href="${escapeHtml(linkOrFallback(facebook))}" target="_blank" rel="noopener" aria-label="Facebook">${icon("facebook", 18)}</a>` : ""}
      ${tiktok ? `<a href="${escapeHtml(linkOrFallback(tiktok))}" target="_blank" rel="noopener" aria-label="TikTok">${icon("tiktok", 18)}</a>` : ""}
      ${whatsapp ? `<a href="${escapeHtml(whatsappHref(whatsapp))}" target="_blank" rel="noopener" aria-label="WhatsApp">${icon("whatsapp", 18)}</a>` : ""}
      ${!facebook && !tiktok && !whatsapp ? `<span class="muted small">${t("common.comingSoon")}</span>` : ""}
    </div><form class="footer-lang" action="/api/locale" method="post"><input type="hidden" name="_csrf" value="${escapeHtml(csrf)}"><input type="hidden" name="_redirect" value="${escapeHtml(switchPath(path))}"><button type="submit" name="locale" value="en" class="${locale === "en" ? "active" : ""}">English</button><button type="submit" name="locale" value="ur" class="${locale === "ur" ? "active" : ""}">اردو</button></form></div>
  </div><div class="container footer-bottom"><span>© ${new Date().getFullYear()} ${escapeHtml(s("hospitalName", locale))}. ${t("footer.rights")}</span><span>${escapeHtml(s("footerNote", locale))}</span></div></footer>`;
}

function header(locale, t, csrf, path) {
  const phone = s("phone", locale);
  const activePath = path.split("?")[0];
  const links = navItems.map(([href, key]) => `<li><a href="${href}" class="${activePath === href || (href === "/doctors" && activePath.startsWith("/doctors/")) ? "active" : ""}">${t(key)}</a></li>`).join("");
  return `<div class="topbar"><div class="container topbar-inner"><div class="topbar-left"><span>${icon("clock", 14)} ${escapeHtml(lines(s("openingHours", locale))[0] || "")}</span>${s("emergencyPhone", locale) ? `<span class="topbar-emergency">${icon("phone", 14)} ${t("home.emergency")}: ${escapeHtml(s("emergencyPhone", locale))}</span>` : ""}</div><form class="lang-switch" action="/api/locale" method="post"><input type="hidden" name="_csrf" value="${escapeHtml(csrf)}"><input type="hidden" name="_redirect" value="${escapeHtml(switchPath(path))}"><button type="submit" name="locale" value="en" class="${locale === "en" ? "active" : ""}">EN</button><button type="submit" name="locale" value="ur" class="${locale === "ur" ? "active" : ""}">اردو</button></form></div></div>
  <header class="site-header"><div class="container header-inner"><a class="brand" href="/"><img src="${escapeHtml(s("logoUrl", locale) || "/images/logo.svg")}" alt="${escapeHtml(s("hospitalName", locale))}"><span><strong>${escapeHtml(s("hospitalName", locale))}</strong><small>${escapeHtml(s("siteTagline", locale))}</small></span></a>
  <nav class="main-nav" id="mainNav"><ul>${links}</ul><div class="mobile-nav-actions"><a class="btn btn-primary" href="/appointment">${t("common.book")}</a><a class="btn btn-outline" href="${escapeHtml(phoneHref(phone))}">${t("common.call")}</a></div></nav>
  <div class="header-actions"><a class="btn btn-primary header-book" href="/appointment">${icon("calendar", 17)} ${t("common.book")}</a><button class="menu-toggle" type="button" aria-label="${escapeHtml(t("common.menu"))}" aria-expanded="false" data-menu-toggle>${icon("menu", 24)}</button></div></div></header>`;
}

function publicLayout({ title, description, locale, path, body, jsonLd = null, csrf }) {
  const t = (key) => translate(locale, key);
  const canonicalPath = path.split("?")[0];
  const explicitLocale = new URL(String(path || "/"), "http://localhost").searchParams.get("lang");
  const canonical = `${config.siteUrl}${canonicalPath}${["en", "ur"].includes(explicitLocale) ? `?lang=${explicitLocale}` : ""}`;
  const orgLd = {
    "@context": "https://schema.org",
    "@type": "MedicalBusiness",
    name: s("hospitalName", "en"),
    description: s("seoDescription", "en"),
    url: config.siteUrl,
    telephone: s("phone", "en") || undefined,
    address: { "@type": "PostalAddress", streetAddress: s("address", "en"), addressCountry: "PK" },
    image: `${config.siteUrl}${s("heroImage", "en") || "/images/hero-care.jpg"}`,
  };
  const scripts = [orgLd, jsonLd].filter(Boolean).map((item) => `<script type="application/ld+json">${JSON.stringify(item).replaceAll("<", "\\u003c")}</script>`).join("");
  return `<!doctype html><html lang="${locale}" dir="${locale === "ur" ? "rtl" : "ltr"}"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${escapeHtml(title)}</title><meta name="description" content="${escapeHtml(description)}">
  <link rel="canonical" href="${escapeHtml(canonical)}"><link rel="alternate" hreflang="en" href="${escapeHtml(`${config.siteUrl}${canonicalPath}?lang=en`)}"><link rel="alternate" hreflang="ur" href="${escapeHtml(`${config.siteUrl}${canonicalPath}?lang=ur`)}"><link rel="alternate" hreflang="x-default" href="${escapeHtml(`${config.siteUrl}${canonicalPath}`)}"><meta property="og:type" content="website"><meta property="og:locale" content="${locale === "ur" ? "ur_PK" : "en_US"}"><meta property="og:locale:alternate" content="${locale === "ur" ? "en_US" : "ur_PK"}"><meta property="og:title" content="${escapeHtml(title)}"><meta property="og:description" content="${escapeHtml(description)}"><meta property="og:url" content="${escapeHtml(canonical)}"><meta property="og:image" content="${escapeHtml(`${config.siteUrl}${s("heroImage", "en") || "/images/hero-care.jpg"}`)}">
  <meta name="theme-color" content="#0b3550"><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css">${scripts}</head>
  <body class="${locale === "ur" ? "urdu" : ""}">${header(locale, t, csrf, path)}<main>${body}</main>${contactStrip(locale, t)}${footer(locale, t, csrf, path)}<script src="/app.js" defer></script></body></html>`;
}

function homePage({ locale, doctors, services, testimonials, csrf, path }) {
  const t = (key) => translate(locale, key);
  const phone = s("phone", locale);
  const why = lines(s("whyUs", locale));
  const specialties = services.filter((item) => !["service-lab", "service-pharmacy"].includes(item.id)).slice(0, 5);
  const heroBody = `<section class="hero"><div class="hero-bg">${img(s("heroImage", locale), "Medical care team", "hero-img", "/images/about-care.jpg")}</div><div class="container hero-grid"><div class="hero-content animate"><span class="hero-badge">${icon("shield", 16)} ${escapeHtml(t("home.heroBadge"))}</span><h1>${escapeHtml(s("heroTitle", locale))}</h1><p>${escapeHtml(s("heroDescription", locale))}</p><div class="hero-actions"><a class="btn btn-primary btn-lg" href="/appointment">${icon("calendar", 19)} ${t("common.book")}</a><a class="btn btn-white btn-lg" href="${escapeHtml(phoneHref(phone))}">${icon("phone", 19)} ${t("common.call")}</a></div><div class="hero-points">${infoList(lines(s("whyUs", locale)).slice(0, 3), "hero-points-list")}</div></div><div class="hero-visual"><div class="hero-float-card"><span class="float-icon">${icon("heartPulse", 24)}</span><div><strong>${escapeHtml(s("statPatients", locale))}</strong><small>${escapeHtml(t("home.trustedCare"))}</small></div></div><div class="hero-float-card bottom">${icon("clockCheck", 22)}<div><strong>${escapeHtml(lines(s("openingHours", locale))[0] || "")}</strong><small>${t("common.hours")}</small></div></div></div></div></section>`;

  const welcomeBody = `<section class="section"><div class="container split"><div class="split-image">${img(s("aboutImage", locale), "Wali Medical Center care", "rounded-image", "/images/about-care.jpg")}<div class="image-badge"><strong>${escapeHtml(s("statDoctors", locale))}</strong><span>${t("nav.doctors")}</span></div></div><div class="split-content"><span class="eyebrow">${t("home.welcomeLabel")}</span><h2>${escapeHtml(s("welcomeTitle", locale))}</h2><p>${escapeHtml(s("welcomeText", locale))}</p>${infoList(why.slice(0, 5))}<div class="stats-row">${[["statPatients", "Patients"], ["statDoctors", "Specialists"], ["statServices", "Services"]].map(([key, label]) => `<div><strong>${escapeHtml(s(key, locale))}</strong><span>${escapeHtml(locale === "ur" ? ({ Patients: "مریض", Specialists: "ماہرین", Services: "خدمات" })[label] : label)}</span></div>`).join("")}</div><p class="muted small">${escapeHtml(s("statYears", locale))}</p></div></div></section>`;

  const doctorBody = `<section class="section section-tint"><div class="container">${sectionHead(t("nav.doctors"), t("home.doctorsTitle"), t("home.doctorsSubtitle"), true)}<div class="doctor-grid">${doctors.slice(0, 6).map((doctor) => doctorCard(doctor, locale, t)).join("")}</div><div class="center-action"><a class="btn btn-outline" href="/doctors">${t("common.allDoctors")} ${icon("arrowRight", 16)}</a></div></div></section>`;

  const specialtyBody = `<section class="section"><div class="container">${sectionHead(t("nav.services"), t("home.specialtiesTitle"), t("home.specialtiesSubtitle"), true)}<div class="service-grid">${specialties.map((service) => serviceCard(service, locale, t, true)).join("")}</div></div></section>`;

  const servicesBody = `<section class="section section-tint"><div class="container">${sectionHead(t("common.learnMore"), t("home.servicesTitle"), t("home.servicesSubtitle"), true)}<div class="service-grid three">${services.slice(0, 6).map((service) => serviceCard(service, locale, t)).join("")}</div><div class="center-action"><a class="btn btn-primary" href="/services">${t("common.learnMore")} ${icon("arrowRight", 16)}</a></div></div></section>`;

  const labBody = `<section class="section"><div class="container split reverse"><div class="split-content"><span class="eyebrow">${t("nav.lab")}</span><h2>${t("home.labTitle")}</h2><p>${escapeHtml(s("labIntro", locale))}</p>${infoList(lines(s("labServices", locale)).slice(0, 5))}<div class="staff-line">${icon("user", 18)}<span>${t("home.labTechnician")}: <strong>${escapeHtml(s("labTechnician", locale))}</strong></span></div><a class="btn btn-primary" href="/laboratory">${t("common.learnMore")}</a></div><div class="split-image">${img(s("labImage", locale), "Laboratory services", "rounded-image", "/images/lab-care.jpg")}</div></div></section>`;

  const pharmacyBody = `<section class="section section-tint"><div class="container split"><div class="split-image">${img(s("pharmacyImage", locale), "Pharmacy services", "rounded-image", "/images/pharmacy-care.jpg")}</div><div class="split-content"><span class="eyebrow">${t("nav.pharmacy")}</span><h2>${t("home.pharmacyTitle")}</h2><p>${escapeHtml(s("pharmacyIntro", locale))}</p>${infoList(lines(s("pharmacyServices", locale)).slice(0, 5))}<div class="staff-line">${icon("user", 18)}<span>${t("home.pharmacist")}: <strong>${escapeHtml(s("pharmacist", locale))}</strong></span></div><a class="btn btn-primary" href="/pharmacy">${t("common.learnMore")}</a></div></div></section>`;

  const testimonialBody = testimonials.length ? `<section class="section"><div class="container">${sectionHead(t("home.testimonialsTitle"), t("home.testimonialsTitle"), t("home.testimonialsSubtitle"), true)}<div class="testimonial-grid">${testimonials.slice(0, 6).map((item) => `<article class="testimonial-card">${stars(item.rating, locale)}<p>“${escapeHtml(localize(item, locale, "message", "message_ur"))}”</p><div class="testimonial-author"><span>${icon("user", 16)}</span><strong>${escapeHtml(localize(item, locale, "patient_name", "patient_name_ur"))}</strong></div></article>`).join("")}</div></div></section>` : "";

  const locationBody = `<section class="section section-tint"><div class="container">${sectionHead(t("home.locationTitle"), t("home.locationTitle"), t("home.locationSubtitle"), true)}<div class="location-grid"><div class="location-info"><div class="location-card">${icon("mapPin", 22)}<div><strong>${escapeHtml(s("hospitalName", locale))}</strong><p>${escapeHtml(s("address", locale))}</p></div></div><div class="location-card">${icon("clock", 22)}<div><strong>${t("common.hours")}</strong><p>${escapeHtml(s("openingHours", locale)).replaceAll("\n", "<br>")}</p></div></div>${phone ? `<div class="location-card">${icon("phone", 22)}<div><strong>${t("common.phone")}</strong><p><a href="${escapeHtml(phoneHref(phone))}">${escapeHtml(phone)}</a></p></div></div>` : ""}</div>${mapBlock(locale, t)}</div></div></section>`;

  return publicLayout({ locale, csrf, path, title: s("seoTitle", locale) || `${s("hospitalName", locale)} | ${s("siteTagline", locale)}`, description: s("seoDescription", locale), body: heroBody + welcomeBody + doctorBody + specialtyBody + servicesBody + labBody + pharmacyBody + testimonialBody + locationBody });
}

function aboutPage({ locale, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("about.title"), t("about.subtitle"), locale) + `<section class="section"><div class="container split"><div class="split-image">${img(s("aboutImage", locale), "About Wali Medical Center", "rounded-image", "/images/about-care.jpg")}</div><div class="split-content"><span class="eyebrow">${t("about.intro")}</span><h2>${escapeHtml(s("hospitalName", locale))}</h2><p>${escapeHtml(s("aboutIntro", locale))}</p><p>${escapeHtml(s("qualityMessage", locale))}</p></div></div></section>
  <section class="section section-tint"><div class="container three-grid">${[["about.mission", "mission", "target"], ["about.vision", "vision", "globe"], ["about.quality", "qualityMessage", "shield"]].map(([label, key, ico]) => `<article class="mission-card"><div class="service-icon">${icon(ico, 24)}</div><h3>${t(label)}</h3><p>${escapeHtml(s(key, locale))}</p></article>`).join("")}</div></section>
  <section class="section"><div class="container two-grid"><div class="panel"><h2>${t("about.values")}</h2>${infoList(lines(s("values", locale)))}</div><div class="panel"><h2>${t("about.facilities")}</h2>${infoList(lines(s("facilities", locale)))}</div></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("about.title")} | ${s("hospitalName", locale)}`, description: s("aboutIntro", locale), body });
}

function doctorsPage({ locale, doctors, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("doctors.title"), t("doctors.subtitle"), locale) + `<section class="section"><div class="container"><div class="doctor-grid">${doctors.map((doctor) => doctorCard(doctor, locale, t)).join("")}</div></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("doctors.title")} | ${s("hospitalName", locale)}`, description: t("doctors.subtitle"), body });
}

function doctorProfilePage({ locale, doctor, schedules, otherDoctors, csrf, path }) {
  const t = (key) => translate(locale, key);
  const name = localize(doctor, locale, "name", "name_ur") || doctor.name;
  const specialty = localize(doctor, locale, "specialty", "specialty_ur") || doctor.specialty;
  const bio = localize(doctor, locale, "biography", "biography_ur");
  const qualifications = localize(doctor, locale, "qualifications", "qualifications_ur");
  const experience = localize(doctor, locale, "experience", "experience_ur");
  const servicesText = localize(doctor, locale, "services", "services_ur");
  const rows = schedules.map((item) => `<tr><td>${escapeHtml(dayName(item.day_of_week, locale))}</td><td>${escapeHtml(timeLabel(item.start_time, locale))} – ${escapeHtml(timeLabel(item.end_time, locale))}</td><td>${escapeHtml(item.shift || "-")}</td><td><span class="pill ${item.is_available ? "pill-green" : "pill-gray"}">${item.is_available ? t("common.available") : t("common.unavailable")}</span></td></tr>`).join("");
  const body = pageHero(name, specialty, locale) + `<section class="section"><div class="container profile-grid"><div class="profile-side"><div class="profile-photo">${img(doctor.photo_url, name, "profile-photo-img")}</div><div class="profile-contact"><a class="btn btn-primary full" href="/appointment?doctor=${encodeURIComponent(doctor.slug)}">${icon("calendar", 17)} ${t("common.book")}</a>${doctor.phone ? `<a class="btn btn-outline full" href="${escapeHtml(phoneHref(doctor.phone))}">${icon("phone", 17)} ${t("doctors.call")}</a>` : `<a class="btn btn-outline full" href="/contact">${icon("phone", 17)} ${t("doctors.call")}</a>`}</div><div class="profile-facts"><div><span>${t("doctors.qualifications")}</span><strong>${escapeHtml(isPlaceholder(qualifications, locale) ? t("common.comingSoon") : qualifications)}</strong></div><div><span>${t("doctors.experience")}</span><strong>${escapeHtml(isPlaceholder(experience, locale) ? t("common.comingSoon") : experience)}</strong></div><div><span>${t("doctors.contact")}</span><strong>${escapeHtml(doctor.phone || s("phone", locale) || t("common.comingSoon"))}</strong></div></div></div>
  <div class="profile-main"><div class="panel"><h2>${t("doctors.bio")}</h2><p>${escapeHtml(isPlaceholder(bio, locale) ? t("common.comingSoon") : bio)}</p></div><div class="panel"><h2>${t("doctors.services")}</h2>${isPlaceholder(servicesText, locale) ? `<p class="muted">${t("common.comingSoon")}</p>` : infoList(lines(servicesText))}</div><div class="panel"><h2>${t("doctors.schedule")}</h2>${rows ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${t("timings.day")}</th><th>${t("common.hours")}</th><th>${t("timings.shift")}</th><th>${t("common.status")}</th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="muted">${escapeHtml(scheduleSummary(doctor.id, locale))}</p>`}</div></div></div></section>
  ${otherDoctors.length ? `<section class="section section-tint"><div class="container">${sectionHead(t("nav.doctors"), t("home.doctorsTitle"), "", true)}<div class="doctor-grid">${otherDoctors.slice(0, 3).map((item) => doctorCard(item, locale, t)).join("")}</div></div></section>` : ""}`;
  const jsonLd = { "@context": "https://schema.org", "@type": "Physician", name: doctor.name, medicalSpecialty: doctor.specialty, url: `${config.siteUrl}/doctors/${doctor.slug}`, image: doctor.photo_url ? `${config.siteUrl}${doctor.photo_url}` : undefined };
  return publicLayout({ locale, csrf, path, title: `${name} | ${s("hospitalName", locale)}`, description: `${name} – ${specialty}. ${bio || s("seoDescription", locale)}`.slice(0, 160), body, jsonLd });
}

function timingsPage({ locale, doctors, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("timings.title"), t("timings.subtitle"), locale) + `<section class="section"><div class="container"><div class="doctor-timings">${doctors.map((doctor) => {
    const schedules = require("../data").getSchedules(doctor.id);
    const rows = schedules.map((item) => `<tr><td>${escapeHtml(dayName(item.day_of_week, locale))}</td><td>${escapeHtml(timeLabel(item.start_time, locale))} – ${escapeHtml(timeLabel(item.end_time, locale))}</td><td>${escapeHtml(item.shift || "-")}</td><td><span class="pill ${item.is_available ? "pill-green" : "pill-gray"}">${item.is_available ? t("timings.available") : t("timings.closed")}</span></td></tr>`).join("");
    return `<article class="timing-card"><div class="timing-head"><div><h3>${escapeHtml(localize(doctor, locale, "name", "name_ur") || doctor.name)}</h3><p>${escapeHtml(localize(doctor, locale, "specialty", "specialty_ur") || doctor.specialty)}</p></div><a class="btn btn-sm btn-primary" href="/appointment?doctor=${encodeURIComponent(doctor.slug)}">${t("common.book")}</a></div>${rows ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${t("timings.day")}</th><th>${t("common.hours")}</th><th>${t("timings.shift")}</th><th>${t("timings.availability")}</th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="muted">${escapeHtml(scheduleSummary(doctor.id, locale))}</p>`}</article>`;
  }).join("")}</div><p class="note-box">${icon("shield", 18)} ${t("timings.note")}</p></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("timings.title")} | ${s("hospitalName", locale)}`, description: t("timings.subtitle"), body });
}

function servicesPage({ locale, services, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("services.title"), t("services.subtitle"), locale) + `<section class="section"><div class="container"><div class="service-grid">${services.map((service) => serviceCard(service, locale, t)).join("")}</div></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("services.title")} | ${s("hospitalName", locale)}`, description: t("services.subtitle"), body });
}

function labPage({ locale, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("lab.title"), t("lab.subtitle"), locale) + `<section class="section"><div class="container split"><div class="split-image">${img(s("labImage", locale), "Laboratory", "rounded-image", "/images/lab-care.jpg")}</div><div class="split-content"><h2>${escapeHtml(s("labIntro", locale))}</h2><div class="staff-card">${icon("user", 22)}<div><span>${t("lab.technician")}</span><strong>${escapeHtml(s("labTechnician", locale))}</strong></div></div><div class="hours-card">${icon("clock", 20)}<div><strong>${t("lab.timings")}</strong><p>${escapeHtml(s("labTimings", locale)).replaceAll("\n", "<br>")}</p></div></div></div></div></section>
  <section class="section section-tint"><div class="container two-grid"><div class="panel"><h2>${t("lab.tests")}</h2>${infoList(lines(s("labTests", locale)))}</div><div class="panel"><h2>${t("lab.services")}</h2>${infoList(lines(s("labServices", locale)))}</div></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("lab.title")} | ${s("hospitalName", locale)}`, description: s("labIntro", locale), body });
}

function pharmacyPage({ locale, csrf, path }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("pharmacy.title"), t("pharmacy.subtitle"), locale) + `<section class="section"><div class="container split reverse"><div class="split-content"><h2>${escapeHtml(s("pharmacyIntro", locale))}</h2><div class="staff-card">${icon("user", 22)}<div><span>${t("pharmacy.pharmacist")}</span><strong>${escapeHtml(s("pharmacist", locale))}</strong></div></div><div class="hours-card">${icon("clock", 20)}<div><strong>${t("pharmacy.hours")}</strong><p>${escapeHtml(s("pharmacyHours", locale)).replaceAll("\n", "<br>")}</p></div></div></div><div class="split-image">${img(s("pharmacyImage", locale), "Pharmacy", "rounded-image", "/images/pharmacy-care.jpg")}</div></div></section>
  <section class="section section-tint"><div class="container"><div class="panel"><h2>${t("pharmacy.services")}</h2>${infoList(lines(s("pharmacyServices", locale)))}</div></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("pharmacy.title")} | ${s("hospitalName", locale)}`, description: s("pharmacyIntro", locale), body });
}

function appointmentForm({ locale, doctors, csrf, selectedDoctor = "" }) {
  const t = (key) => translate(locale, key);
  const minDate = localDateString();
  return `<form id="appointmentForm" class="appointment-form" action="/api/appointments" method="post">
    <input type="hidden" name="_csrf" value="${escapeHtml(csrf)}">
    <div class="form-row"><label>${t("appointment.name")}<input type="text" name="patientName" required maxlength="100" autocomplete="name"></label><label>${t("appointment.phone")}<input type="tel" name="phone" required maxlength="30" autocomplete="tel" pattern="[0-9+()\\s-]{6,30}"></label></div>
    <div class="form-row three"><label>${t("appointment.age")}<input type="number" name="age" required min="1" max="120"></label><label>${t("appointment.gender")}<select name="gender" required><option value="">${t("appointment.choose")}</option><option value="male">${t("appointment.male")}</option><option value="female">${t("appointment.female")}</option><option value="other">${t("appointment.other")}</option></select></label><label>${t("appointment.doctor")}<select name="doctorId" id="doctorSelect" required><option value="">${t("appointment.choose")}</option>${doctors.map((doctor) => `<option value="${escapeHtml(doctor.id)}"${doctor.slug === selectedDoctor ? " selected" : ""}>${escapeHtml(localize(doctor, locale, "name", "name_ur") || doctor.name)} — ${escapeHtml(localize(doctor, locale, "specialty", "specialty_ur") || doctor.specialty)}</option>`).join("")}</select></label></div>
    <div class="form-row"><label>${t("appointment.date")}<input type="date" name="date" id="appointmentDate" min="${minDate}" required></label><label>${t("appointment.time")}<select name="time" id="appointmentTime" required disabled data-placeholder="${escapeHtml(t("appointment.selectDoctorDate"))}" data-loading="${escapeHtml(t("appointment.loading"))}" data-no-slots="${escapeHtml(t("appointment.noSlots"))}" data-error="${escapeHtml(t("appointment.loadError"))}" data-choose="${escapeHtml(t("appointment.choose"))}"><option value="">${t("appointment.selectDoctorDate")}</option></select></label></div>
    <label>${t("appointment.reason")}<textarea name="reason" rows="4" required maxlength="1000"></textarea></label>
    <div id="appointmentResult" class="form-message" aria-live="polite"></div>
    <button class="btn btn-primary btn-lg full" type="submit">${icon("calendar", 18)} ${t("common.submit")}</button>
    <p class="form-note">${icon("shield", 15)} ${t("appointment.privacy")}</p>
  </form>`;
}

function appointmentPage({ locale, doctors, csrf, path, selectedDoctor = "", success = false, error = "" }) {
  const t = (key) => translate(locale, key);
  const body = pageHero(t("appointment.title"), t("appointment.subtitle"), locale) + `<section class="section"><div class="container appointment-layout"><div class="panel form-panel">${success ? `<div class="alert success">${icon("check", 18)} ${t("appointment.success")}</div>` : ""}${error ? `<div class="alert error">${escapeHtml(error)}</div>` : ""}<h2>${t("appointment.title")}</h2><p class="muted">${escapeHtml(s("appointmentNote", locale))}</p>${appointmentForm({ locale, doctors, csrf, selectedDoctor })}</div>
  <aside class="appointment-side"><div class="side-card">${icon("shield", 22)}<h3>${t("home.trustedCare")}</h3><p>${escapeHtml(s("welcomeText", locale))}</p></div><div class="side-card">${icon("clock", 22)}<h3>${t("common.hours")}</h3><p>${escapeHtml(s("openingHours", locale)).replaceAll("\n", "<br>")}</p></div><div class="side-card">${icon("phone", 22)}<h3>${t("appointment.help")}</h3><p><a href="${escapeHtml(phoneHref(s("phone", locale)))}">${escapeHtml(s("phone", locale) || t("contact.noPhone"))}</a></p></div></aside></div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("appointment.title")} | ${s("hospitalName", locale)}`, description: t("appointment.subtitle"), body });
}

function contactPage({ locale, csrf, path, success = false, error = "" }) {
  const t = (key) => translate(locale, key);
  const phone = s("phone", locale);
  const whatsapp = s("whatsapp", locale);
  const email = s("email", locale);
  const body = pageHero(t("contact.title"), t("contact.subtitle"), locale) + `<section class="section"><div class="container two-grid"><div class="contact-details">
    <div class="contact-card">${icon("mapPin", 22)}<div><strong>${t("common.address")}</strong><p>${escapeHtml(s("address", locale))}</p>${s("mapsUrl", locale) ? `<a class="text-link" href="${escapeHtml(linkOrFallback(s("mapsUrl", locale)))}" target="_blank" rel="noopener">${t("common.directions")} ${icon("arrowRight", 14)}</a>` : ""}</div></div>
    <div class="contact-card">${icon("phone", 22)}<div><strong>${t("common.phone")}</strong><p><a href="${escapeHtml(phoneHref(phone))}">${escapeHtml(phone || t("contact.noPhone"))}</a></p></div></div>
    ${whatsapp ? `<div class="contact-card">${icon("whatsapp", 22)}<div><strong>${t("contact.whatsapp")}</strong><p><a href="${escapeHtml(whatsappHref(whatsapp))}" target="_blank" rel="noopener">${escapeHtml(whatsapp)}</a></p></div></div>` : ""}
    ${email ? `<div class="contact-card">${icon("mail", 22)}<div><strong>${t("common.email")}</strong><p><a href="mailto:${escapeHtml(email)}">${escapeHtml(email)}</a></p></div></div>` : ""}
    <div class="contact-card">${icon("clock", 22)}<div><strong>${t("common.hours")}</strong><p>${escapeHtml(s("openingHours", locale)).replaceAll("\n", "<br>")}</p></div></div>
    </div><div class="panel"><h2>${t("contact.formTitle")}</h2>${success ? `<div class="alert success">${icon("check", 18)} ${escapeHtml(locale === "ur" ? "آپ کا پیغام موصول ہو گیا ہے۔" : "Your message has been received.")}</div>` : ""}${error ? `<div class="alert error">${escapeHtml(error)}</div>` : ""}<form class="contact-form" action="/api/contact" method="post"><input type="hidden" name="_csrf" value="${escapeHtml(csrf)}"><div class="form-row"><label>${t("appointment.name")}<input type="text" name="name" required maxlength="100"></label><label>${t("common.phone")}<input type="tel" name="phone" required maxlength="30"></label></div><label>${t("common.email")}<input type="email" name="email" maxlength="150"></label><label>${t("appointment.reason")}<textarea name="message" rows="5" required maxlength="2000"></textarea></label><button class="btn btn-primary full" type="submit">${icon("mail", 17)} ${t("common.sendMessage")}</button></form></div></div></section>
  <section class="section section-tint"><div class="container">${sectionHead(t("contact.mapTitle"), t("contact.mapTitle"), "", true)}${mapBlock(locale, t)}</div></section>`;
  return publicLayout({ locale, csrf, path, title: `${t("contact.title")} | ${s("hospitalName", locale)}`, description: t("contact.subtitle"), body });
}

function notFoundPage({ locale, csrf, path }) {
  const t = (key) => translate(locale, key);
  return publicLayout({ locale, csrf, path, title: `404 | ${s("hospitalName", locale)}`, description: "Page not found", body: `<section class="section center-empty"><div class="container"><h1>404</h1><p>${escapeHtml(locale === "ur" ? "یہ صفحہ دستیاب نہیں ہے۔" : "This page could not be found.")}</p><a class="btn btn-primary" href="/">${t("nav.home")}</a></div></section>` });
}

module.exports = {
  publicLayout,
  homePage,
  aboutPage,
  doctorsPage,
  doctorProfilePage,
  timingsPage,
  servicesPage,
  labPage,
  pharmacyPage,
  appointmentPage,
  contactPage,
  notFoundPage,
};
