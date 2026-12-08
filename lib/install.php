<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

function install_schema(): void
{
    $sql = (string) file_get_contents(dirname(__DIR__) . '/schema.sql');
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            db()->exec($statement);
        }
    }
}

function install_settings_seed(): array
{
    return [
        ["hospitalName", "Wali Medical Center", "ولی میڈیکل سنٹر", "general"],
        ["siteTagline", "Compassionate care, closer to home", "ہمدردی سے بھری صحت کی سہولت، آپ کے قریب", "general"],
        ["logoUrl", "/images/logo.svg", "", "general"],
        ["heroTitle", "Trusted healthcare for every member of your family", "آپ کے خاندان کے ہر فرد کے لیے قابلِ اعتماد صحت کی دیکھ بھال", "home"],
        ["heroDescription", "Experienced specialists, modern diagnostics and a patient-first approach — all under one roof at Wali Medical Center.", "تجربہ کار ماہرین، جدید تشخیصی سہولیات اور مریض کو ترجیح دینے والا نقطۂ نظر — ولی میڈیکل سنٹر کے ایک ہی چھت تلے۔", "home"],
        ["heroImage", "/images/hero-care.jpg", "", "home"],
        ["welcomeTitle", "Welcome to Wali Medical Center", "ولی میڈیکل سنٹر میں خوش آمدید", "home"],
        ["welcomeText", "We are dedicated to providing accessible, ethical and high-quality medical care in a calm and welcoming environment. Our team combines clinical expertise with genuine compassion, so every patient feels heard, respected and well cared for.", "ہم ایک پرسکون اور خوش آئند ماحول میں قابلِ رسائی، اخلاقی اور اعلیٰ معیار کی طبی دیکھ بھال فراہم کرنے کے لیے پرعزم ہیں۔ ہماری ٹیم طبی مہارت اور حقیقی ہمدردی کو یکجا کرتی ہے تاکہ ہر مریض محسوس کرے کہ اس کی بات سنی جا رہی ہے، اس کا احترام کیا جا رہا ہے اور اس کی اچھی دیکھ بھال کی جا رہی ہے۔", "home"],
        ["openingHours", "Monday – Saturday: 8:00 AM – 8:00 PM\nSunday: Emergency services only", "پیر – ہفتہ: صبح 8:00 – شام 8:00\nاتوار: صرف ہنگامی خدمات", "general"],
        ["emergencyPhone", "", "", "general"],
        ["statPatients", "12,000+", "12,000+", "home"],
        ["statDoctors", "6", "6", "home"],
        ["statServices", "7", "7", "home"],
        ["statYears", "Serving with care", "دیکھ بھال کے ساتھ خدمت", "home"],
        ["whyUs", "Experienced specialist consultants\nModern laboratory and diagnostics\nOn-site pharmacy\nPatient-focused appointment system\nClean, comfortable consultation rooms", "تجربہ کار ماہرین\nجدید لیبارٹری اور تشخیص\nان ہاؤس فارمیسی\nمریض پر مرکوز اپائنٹمنٹ سسٹم\nصاف اور آرام دہ مشاورت کے کمرے", "home"],
        ["aboutIntro", "Wali Medical Center is a multi-specialty healthcare center serving the community near Nahar Gharra, opposite Kattling Mela. We bring together experienced doctors, diagnostics and pharmacy services in one convenient location.", "ولی میڈیکل سنٹر ایک کثیر الجہتی صحت کی سہولت ہے جو نہر غاڑہ، بالمقابل کاٹلنگ میلہ کی آبادی کو خدمات فراہم کرتی ہے۔ ہم تجربہ کار ڈاکٹروں، تشخیصی سہولیات اور فارمیسی کو ایک آسان مقام پر یکجا کرتے ہیں۔", "about"],
        ["mission", "To make reliable, affordable and compassionate healthcare available to every family in our community.", "ہماری کمیونٹی کے ہر خاندان کے لیے قابلِ بھروسہ، سستی اور ہمدرد صحت کی دیکھ بھال کو دستیاب بنانا۔", "about"],
        ["vision", "To be the preferred neighborhood medical center known for clinical excellence, integrity and patient dignity.", "طبی بہترین کارکردگی، امانت داری اور مریض کی عزت کے لیے مشہور، پسندیدہ مقامی طبی مرکز بننا۔", "about"],
        ["values", "Compassion and respect\nClinical integrity\nClean and safe environment\nContinuous learning\nAccessibility for all", "ہمدردی اور احترام\nطبی امانت داری\nصاف اور محفوظ ماحول\nمسلسل سیکھنا\nسب کے لیے رسائی", "about"],
        ["facilities", "Consultation rooms\nModern laboratory\nPharmacy\nWaiting area\nEmergency support\nDigital appointment system", "مشاورت کے کمرے\nجدید لیبارٹری\nفارمیسی\nانتظار گاہ\nہنگامی سہولت\nڈیجیٹل اپائنٹمنٹ سسٹم", "about"],
        ["aboutImage", "/images/about-care.jpg", "", "about"],
        ["qualityMessage", "Quality is not an act at Wali Medical Center — it is our daily standard. From the first greeting to follow-up care, every step is designed around patient safety, clear communication and better outcomes.", "ولی میڈیکل سنٹر میں معیار کوئی عمل نہیں بلکہ ہمارا روزمرہ معیار ہے۔ پہلے استقبال سے لے کر فالو اپ تک، ہر قدم مریض کی حفاظت، واضح بات چیت اور بہتر نتائج کے گرد ڈیزائن کیا گیا ہے۔", "about"],
        ["labIntro", "Our laboratory supports accurate and timely diagnosis with a clean, modern setup and a careful approach to every sample.", "ہماری لیبارٹری صاف اور جدید سہولت کے ساتھ ہر نمونے کو احتیاط سے سنبھال کر درست اور بروقت تشخیص میں مدد دیتی ہے۔", "lab"],
        ["labServices", "Blood tests\nUrine tests\nBiochemistry\nHematology\nSerology\nScreening packages", "خون کے ٹیسٹ\nپیشاب کے ٹیسٹ\nبائیو کیمسٹری\nہیمیٹولوجی\nسیرولوجی\nاسکریننگ پیکجز", "lab"],
        ["labTests", "Complete Blood Count (CBC)\nBlood Sugar (FBS / RBS / HbA1c)\nLipid Profile\nLiver Function Tests\nKidney Function Tests\nThyroid Profile\nUrine Full Report\nVitamin D\nMalaria / Dengue screening", "مکمل خون کی گنتی (CBC)\nشوگر (FBS / RBS / HbA1c)\nلیپیڈ پروفائل\nجگر کے فنکشن ٹیسٹ\nگردے کے فنکشن ٹیسٹ\nتھائیرائیڈ پروفائل\nپیشاب کی مکمل رپورٹ\nوٹامن ڈی\nملیریا / ڈینگی اسکریننگ", "lab"],
        ["labTimings", "Monday – Saturday: 8:00 AM – 6:00 PM\nSunday: Closed", "پیر – ہفتہ: صبح 8:00 – شام 6:00\nاتوار: بند", "lab"],
        ["labImage", "/images/lab-care.jpg", "", "lab"],
        ["labTechnician", "Younas Khan", "یونس خان", "lab"],
        ["pharmacyIntro", "Our on-site pharmacy makes it easier to access prescribed medicines and basic health products without an extra stop.", "ہماری ان ہاؤس فارمیسی تجویز کردہ ادویات اور بنیادی صحت کی مصنوعات تک آسان رسائی فراہم کرتی ہے۔", "pharmacy"],
        ["pharmacyServices", "Prescription medicines\nOver-the-counter medicines\nBasic health supplies\nMedication guidance\nHealthcare products", "نسخے کی دوائیں\nعام دوائیں\nبنیادی صحت کی مصنوعات\nادویات کے استعمال کی رہنمائی\nصحت کی مصنوعات", "pharmacy"],
        ["pharmacyHours", "Monday – Saturday: 8:00 AM – 8:00 PM\nSunday: Emergency support only", "پیر – ہفتہ: صبح 8:00 – شام 8:00\nاتوار: صرف ہنگامی سہولت", "pharmacy"],
        ["pharmacyImage", "/images/pharmacy-care.jpg", "", "pharmacy"],
        ["pharmacist", "Saleem Shah", "سلیم شاہ", "pharmacy"],
        ["phone", "", "", "contact"],
        ["whatsapp", "", "", "contact"],
        ["email", "", "", "contact"],
        ["facebook", "", "", "contact"],
        ["tiktok", "", "", "contact"],
        ["address", "Nahar Gharra, opposite Kattling Mela, Pakistan", "نہر غاڑہ، بالمقابل کاٹلنگ میلہ، پاکستان", "contact"],
        ["mapsUrl", "https://maps.app.goo.gl/cJmvhcsyFwf7K2Bo8", "", "contact"],
        ["mapEmbedUrl", "", "", "contact"],
        ["footerText", "Wali Medical Center — dependable care, modern diagnostics and a friendly team dedicated to our community.", "ولی میڈیکل سنٹر — قابلِ اعتماد دیکھ بھال، جدید تشخیص اور ہماری کمیونٹی کے لیے وقف ایک دوستانہ ٹیم۔", "footer"],
        ["footerNote", "Patient privacy is important to us. Appointment information is never displayed publicly.", "مریض کی رازداری ہمارے لیے اہم ہے۔ اپائنٹمنٹ کی معلومات کبھی عوامی طور پر ظاہر نہیں کی جاتی۔", "footer"],
        ["appointmentNote", "Choose a doctor to see available days and time slots. Slots are released once an appointment is requested.", "ڈاکٹر منتخب کریں تاکہ دستیاب دن اور اوقات دکھائے جا سکیں۔ اپائنٹمنٹ کی درخواست کے بعد سلاٹ بند ہو جاتا ہے۔", "appointment"],
        ["seoTitle", "Wali Medical Center | Trusted Healthcare in Pakistan", "ولی میڈیکل سنٹر | پاکستان میں قابلِ اعتماد صحت کی دیکھ بھال", "seo"],
        ["seoDescription", "Wali Medical Center offers specialist consultations, modern laboratory services and an on-site pharmacy in a patient-focused environment.", "ولی میڈیکل سنٹر ماہرانہ مشاورت، جدید لیبارٹری سہولیات اور ان ہاؤس فارمیسی پیش کرتا ہے۔", "seo"],
    ];
}

function seed_database(): void
{
    if (trim((string) (config()['adminPassword'] ?? '')) === '') {
        throw new RuntimeException('ADMIN_PASSWORD is not set. Copy .env.example to .env and set a strong ADMIN_PASSWORD before running setup.');
    }
    install_schema();
    $db = db();
    $timestamp = now();
    $passwordHash = hash_password(config()['adminPassword']);
    $config = config();
    $adminEmail = strtolower(trim((string) $config['adminEmail']));

    $find = $db->prepare('SELECT id FROM admin_users WHERE email = ? LIMIT 1');
    $find->execute([$adminEmail]);
    $admin = $find->fetch();
    if ($admin) {
        $update = $db->prepare('UPDATE admin_users SET email = ?, name = ?, password_hash = ?, updated_at = ? WHERE id = ?');
        $update->execute([$adminEmail, $config['adminName'], $passwordHash, $timestamp, $admin['id']]);
    } else {
        $insert = $db->prepare('INSERT INTO admin_users (id, email, name, password_hash, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
        $insert->execute([uuid(), $adminEmail, $config['adminName'], $passwordHash, $timestamp, $timestamp]);
    }

    $settingInsert = $db->prepare('INSERT IGNORE INTO settings (`key`, `value`, value_ur, category, updated_at) VALUES (?, ?, ?, ?, ?)');
    foreach (install_settings_seed() as $row) {
        [$key, $value, $valueUr, $category] = $row;
        $settingInsert->execute([$key, $value, $valueUr === '' ? null : $valueUr, $category, $timestamp]);
    }

    $doctorsSeed = [
        ["dr-kamran-khan", "Dr. Kamran Khan", "Medical Specialist", "میڈیکل اسپیشلسٹ", 1],
        ["dr-kamran-durrani", "Dr. Kamran Durrani", "Skin Specialist / Dermatologist", "جلدی امراض کے ماہر / ڈرمیٹولوجسٹ", 2],
        ["dr-nadia-ashiq", "Dr. Nadia Ashiq", "Skin Specialist / Dermatologist", "جلدی امراض کے ماہر / ڈرمیٹولوجسٹ", 3],
        ["dr-saima-amin", "Dr. Saima Amin", "Gynaecologist", "گائناکالوجسٹ", 4],
        ["dr-muhammad-irfan", "Dr. Muhammad Irfan", "Urologist", "یورولوجسٹ", 5],
        ["dr-numan-saber", "Dr. Numan Saber", "Cardiologist", "کارڈیالوجسٹ", 6],
    ];
    $doctorFind = $db->prepare('SELECT id FROM doctors WHERE slug = ? LIMIT 1');
    $doctorInsert = $db->prepare('INSERT INTO doctors (id, slug, name, name_ur, specialty, specialty_ur, qualifications, qualifications_ur, experience, experience_ur, short_intro, short_intro_ur, biography, biography_ur, services, services_ur, phone, email, photo_url, display_order, is_active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, ?, 1, ?, ?)');
    $doctorIds = [];
    foreach ($doctorsSeed as $row) {
        [$slug, $name, $specialty, $specialtyUr, $order] = $row;
        $doctorFind->execute([$slug]);
        $existing = $doctorFind->fetch();
        if ($existing) {
            $doctorIds[$slug] = $existing['id'];
        } else {
            $id = uuid();
            $doctorIds[$slug] = $id;
            $doctorInsert->execute([$id, $slug, $name, null, $specialty, $specialtyUr, $order, $timestamp, $timestamp]);
        }
    }

    $serviceData = [
        ["service-general", "General Medical Consultation", "عام طبی مشاورت", "Assessment, diagnosis and treatment planning for a wide range of everyday health concerns.", "روزمرہ کی مختلف صحت کی شکایات کا جائزہ، تشخیص اور علاج کا منصوبہ۔", "dr-kamran-khan", "stethoscope", 1],
        ["service-dermatology", "Dermatology / Skin Care", "جلدی امراض / جلد کی دیکھ بھال", "Consultation for acne, pigmentation, hair concerns, allergies and other skin conditions.", "مہاسے، رنگت، بالوں کے مسائل، الرجی اور دیگر جلدی امراض کے لیے مشاورت۔", "dr-kamran-durrani", "sparkles", 2],
        ["service-gynaecology", "Gynaecology", "گائناکالوجی", "Women's health consultations with a respectful and comfortable approach.", "خواتین کی صحت کے لیے معتبر اور آرام دہ ماحول میں مشاورت۔", "dr-saima-amin", "heart", 3],
        ["service-urology", "Urology", "یورولوجی", "Evaluation and management of urinary and related health concerns.", "پیشاب اور متعلقہ صحت کی شکایات کا جائزہ اور انتظام۔", "dr-muhammad-irfan", "activity", 4],
        ["service-cardiology", "Cardiology", "کارڈیالوجی", "Heart health assessment and guidance for blood pressure and cardiac concerns.", "دل کی صحت کا جائزہ اور بلڈ پریشر و قلبی مسائل کے لیے رہنمائی۔", "dr-numan-saber", "heartPulse", 5],
        ["service-lab", "Laboratory Services", "لیبارٹری سہولیات", "Accurate diagnostic testing with careful sample handling and timely reporting.", "محتاط نمونہ انتظام اور بروقت رپورٹس کے ساتھ درست تشخیصی ٹیسٹ۔", null, "microscope", 6],
        ["service-pharmacy", "Pharmacy", "فارمیسی", "Prescription medicines, health supplies and helpful medication guidance.", "نسخے کی دوائیں، صحت کی مصنوعات اور ادویات کے استعمال کی مفید رہنمائی۔", null, "pill", 7],
    ];
    $serviceInsert = $db->prepare('INSERT IGNORE INTO services (id, title, title_ur, description, description_ur, icon, doctor_id, display_order, is_active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
    foreach ($serviceData as $row) {
        [$id, $title, $titleUr, $description, $descriptionUr, $doctorSlug, $icon, $order] = $row;
        $serviceInsert->execute([$id, $title, $titleUr, $description, $descriptionUr, $icon, $doctorSlug ? $doctorIds[$doctorSlug] : null, $order, $timestamp, $timestamp]);
    }

    $testimonials = [
        ["testimonial-1", "Sample testimonial", "نمونہ تعریف", "This space is ready for a real patient review. Replace this text from the admin dashboard.", "یہ جگہ اصل مریض کی رائے کے لیے تیار ہے۔ اس متن کو ایڈمن ڈیش بورڈ سے تبدیل کریں۔", 5, 1],
        ["testimonial-2", "Sample testimonial", "نمونہ تعریف", "Add a short, authentic patient experience here through the testimonials manager.", "ایڈمن ڈیش بورڈ کے ذریعے یہاں مختصر، مستند مریض کا تجربہ شامل کریں۔", 5, 2],
        ["testimonial-3", "Sample testimonial", "نمونہ تعریف", "Patient feedback can be published in English and Urdu after review.", "مریضوں کی رائے جائزے کے بعد انگریزی اور اردو دونوں میں شائع کی جا سکتی ہے۔", 5, 3],
    ];
    $testimonialInsert = $db->prepare('INSERT IGNORE INTO testimonials (id, patient_name, patient_name_ur, message, message_ur, rating, is_active, display_order, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)');
    foreach ($testimonials as $row) {
        [$id, $name, $nameUr, $message, $messageUr, $rating, $order] = $row;
        $testimonialInsert->execute([$id, $name, $nameUr, $message, $messageUr, $rating, $order, $timestamp, $timestamp]);
    }
}

function install_create_database(): void
{
    $name = config()['db']['name'];
    $pdo = db_server();
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

function install_cli(): void
{
    date_default_timezone_set(config()['timezone']);
    $args = $GLOBALS['argv'] ?? [];
    $joined = implode(' ', $args);
    if (strpos($joined, '--reset') !== false) {
        $name = config()['db']['name'];
        $pdo = db_server();
        $pdo->exec('DROP DATABASE IF EXISTS `' . str_replace('`', '', $name) . '`');
        fwrite(STDOUT, "Database dropped. Run `php install.php --setup` to recreate it.\n");
        return;
    }
    if (strpos($joined, '--setup') !== false || count($args) <= 1) {
        install_create_database();
        install_schema();
        seed_database();
        fwrite(STDOUT, 'Database ready. Admin login: ' . config()['adminEmail'] . "\n");
        return;
    }
    fwrite(STDOUT, "Usage: php install.php --setup | --reset\n");
}

if (PHP_SAPI === 'cli' && isset($GLOBALS['argv'][0]) && realpath($GLOBALS['argv'][0]) === realpath(__FILE__)) {
    install_cli();
}
