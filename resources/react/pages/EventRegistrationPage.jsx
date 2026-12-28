import { useEffect, useMemo, useRef, useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

const IDENTITY_LOCAL = {
    label: 'NIK',
    hint: '16 digit. Wilayah, jenis kelamin, dan tanggal lahir akan terisi otomatis. Nomor ini disimpan terenkripsi dan hanya digunakan untuk identifikasi pendaftaran.',
};
const IDENTITY_FOREIGN = {
    label: 'Nomor paspor',
    hint: 'Nomor paspor sesuai dokumen yang Anda miliki. Tanpa NIK, jenis kelamin dan tanggal lahir diisi sendiri di bawah. Nomor ini disimpan terenkripsi dan hanya dipakai untuk identifikasi pendaftaran.',
};

const rupiah = (amount) => `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`;

function todayIso() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

function formatShortDate(value) {
    if (!value) return null;
    const [year, month, day] = value.split('-');

    return `${day}/${month}/${year}`;
}

function dateFallsWithin(day, startsOn, endsOn) {
    if (startsOn && day < startsOn) return false;
    if (endsOn && day > endsOn) return false;

    return true;
}

function waveRangeLabel(wave) {
    const from = formatShortDate(wave.starts_on);
    const to = formatShortDate(wave.ends_on);
    if (from && to) return `${from}–${to}`;
    if (from) return `mulai ${from}`;
    if (to) return `sampai ${to}`;

    return 'tanpa batas tanggal';
}

function resolvePricing(rule) {
    const day = todayIso();
    const waves = Array.isArray(rule.pricing_waves) ? rule.pricing_waves : [];
    const activeWave = waves.find((wave) => dateFallsWithin(day, wave.starts_on, wave.ends_on)) ?? null;
    const baseApplies = dateFallsWithin(day, rule.base_starts_on, rule.base_ends_on);
    const amount = (key) => {
        if (activeWave && activeWave[key] != null) return Number(activeWave[key]);
        if (!baseApplies) return 0;

        return Number(rule[key] ?? 0);
    };
    const nullableAmount = (key) => {
        if (activeWave && activeWave[key] != null) return Number(activeWave[key]);
        if (!baseApplies) return null;

        return rule[key] == null ? null : Number(rule[key]);
    };

    return {
        wave: activeWave,
        baseApplies,
        packageFee: amount('package_fee'),
        extraRaceFee: amount('extra_race_fee'),
        outsideRaceFee: amount('outside_race_fee'),
        discountPercent: nullableAmount('discount_percent'),
        discountAmount: nullableAmount('discount_amount'),
    };
}

function ageOnEventDate(birthDate, eventDate) {
    const [birthYear, birthMonth, birthDay] = birthDate.split('-').map(Number);
    const [eventYear, eventMonth, eventDay] = eventDate.split('-').map(Number);
    const birthdayIsAfterEventDate = eventMonth < birthMonth
        || (eventMonth === birthMonth && eventDay < birthDay);

    return eventYear - birthYear - Number(birthdayIsAfterEventDate);
}

function eligibilityTypeOf(rule) {
    if (rule.eligibility_type) return rule.eligibility_type;
    if (rule.minimum_age != null || rule.maximum_age != null) return 'age';
    if (Array.isArray(rule.birth_years) && rule.birth_years.length > 0) return 'birth_year';

    return 'birth_date';
}

function eligibleRulesFor(rules, dateOfBirth, gender, eventDate) {
    if (!dateOfBirth || !gender) {
        return [];
    }
    const birthYear = Number(dateOfBirth.slice(0, 4));
    const age = eventDate ? ageOnEventDate(dateOfBirth, eventDate) : null;

    return rules.filter((rule) => {
        const type = eligibilityTypeOf(rule);
        const meets = type === 'birth_year'
            ? Array.isArray(rule.birth_years) && rule.birth_years.map(Number).includes(birthYear)
            : type === 'age'
                ? (rule.minimum_age == null || age >= Number(rule.minimum_age))
                    && (rule.maximum_age == null || age <= Number(rule.maximum_age))
                : (!rule.birth_date_from || !rule.birth_date_to
                    || (dateOfBirth >= rule.birth_date_from && dateOfBirth <= rule.birth_date_to));

        return meets && (rule.genders ?? []).includes(gender);
    });
}

function buildPreview({ eligibleRules, selectedRaces, categoryStatuses, hasEligibilityDetails }) {
    const candidates = eligibleRules
        .map((rule) => {
            const categoryRaces = (rule.races ?? []).map(String);
            const inCategory = selectedRaces.filter((race) => categoryRaces.includes(race));
            const outside = selectedRaces.filter((race) => !categoryRaces.includes(race));

            return { rule, inCategory, outside };
        })
        .filter((candidate) => candidate.inCategory.length > 0)
        .sort((a, b) => a.outside.length - b.outside.length);
    const best = candidates[0] ?? null;

    if (!best) {
        const message = !hasEligibilityDetails
            ? 'Kategori atlet akan ditetapkan setelah pemilik event mengonfirmasi pendaftaran.'
            : eligibleRules.length === 0
                ? 'Tidak ada kategori yang sesuai dengan metode kelayakan dan gender atlet.'
                : 'Pilih mata lomba yang diizinkan untuk kategori atlet.';

        return { text: message, assigned: false };
    }

    const matchingRule = best.rule;
    const requiredRaces = Math.max(1, Number(matchingRule.required_races ?? 1));
    const pricing = resolvePricing(matchingRule);
    const packageFee = pricing.packageFee;
    const extraRaceFee = pricing.extraRaceFee;
    const outsideRaceFee = pricing.outsideRaceFee;
    const extraRaces = Math.max(0, best.inCategory.length - requiredRaces);
    const extraTotal = extraRaces * extraRaceFee;
    const outsideRaces = matchingRule.outside_obligation ? selectedRaces.length : best.outside.length;
    const outsideTotal = outsideRaces * outsideRaceFee;
    const subtotal = packageFee + extraTotal + outsideTotal;
    const percent = pricing.discountPercent ?? 0;
    const fixed = pricing.discountAmount ?? 0;
    const discountTotal = Math.round(subtotal * percent / 100) + fixed;
    const total = Math.max(0, subtotal - discountTotal);
    const minimumMet = best.inCategory.length >= requiredRaces;

    const lines = [];
    lines.push(`Kategori: ${matchingRule.name}`);
    lines.push(`Minimal ${requiredRaces} mata lomba wajib`);
    if (pricing.wave) {
        lines.push(`Gelombang: ${pricing.wave.label || 'Tanpa nama'} (${waveRangeLabel(pricing.wave)})`);
        const lockUntil = formatShortDate(pricing.wave.ends_on);
        if (lockUntil) {
            lines.push(`Bayar sebelum ${lockUntil} agar harga ini tetap berlaku`);
        }
    }
    if (packageFee > 0) {
        lines.push(`Harga paket: ${rupiah(packageFee)}`);
    }
    if (best.inCategory.length > 0) {
        lines.push(`Mata lomba paket: ${best.inCategory.join(', ')}`);
    }
    if (outsideRaces > 0 && outsideRaceFee > 0) {
        lines.push(`Mata lomba luar kategori: ${best.outside.join(', ')}`);
        lines.push(`Biaya luar kategori: ${rupiah(outsideRaceFee)} × ${outsideRaces} = ${rupiah(outsideTotal)}`);
    }
    if (extraRaces > 0 && extraRaceFee > 0) {
        lines.push(`Biaya tambahan: ${rupiah(extraRaceFee)} × ${extraRaces} = ${rupiah(extraTotal)}`);
    }
    if (discountTotal > 0) {
        const parts = [];
        if (percent > 0) parts.push(`${percent}%`);
        if (fixed > 0) parts.push(rupiah(fixed));
        lines.push(`Diskon: ${parts.join(' + ')} (${rupiah(discountTotal)})`);
    }

    if (!pricing.wave && !pricing.baseApplies) {
        lines.push('Tarif belum berlaku untuk hari ini. Hubungi pengelola kejuaraan.');

        return { text: lines.join('\n'), assigned: false };
    }

    lines.push(`Total: ${rupiah(total)}`);

    const quota = categoryStatuses[matchingRule.name];
    if (quota && quota.open === false) {
        const reason = quota.override === 'closed' ? 'ditutup oleh pengelola' : 'penuh';
        lines.push(quota.quota
            ? `Kategori ini ${reason}. Kuota ${quota.quota} peserta, sudah ${quota.confirmed} terkonfirmasi.`
            : `Kategori ini ${reason}.`);
        lines.push('Anda tetap boleh mengajukan pendaftaran supaya biodata tersimpan.');
    }

    return {
        text: minimumMet
            ? lines.join('\n')
            : `Kategori ${matchingRule.name} wajib diikuti minimal ${requiredRaces} mata lomba.\n${lines.slice(1).join('\n')}`,
        assigned: minimumMet,
    };
}

function EventRegistrationPage(props) {
    const { event, eventSponsor, oldInput, errors, validationErrors, routes, today } = props;
    const isForeignInitial = oldInput.is_foreign_national === '1';

    const [foreign, setForeign] = useState(isForeignInitial);
    const [identity, setIdentity] = useState(isForeignInitial ? oldInput.passport_number : oldInput.nik);
    const [gender, setGender] = useState(oldInput.gender);
    const [dateOfBirth, setDateOfBirth] = useState(oldInput.date_of_birth);
    const [address, setAddress] = useState(oldInput.address);
    const [races, setRaces] = useState(oldInput.races ?? []);
    const [locked, setLocked] = useState(!isForeignInitial && oldInput.gender !== '' && oldInput.date_of_birth !== '');
    const [feedback, setFeedback] = useState({ message: '', error: false });

    const addressTouched = useRef(oldInput.address.trim() !== '');
    const requestId = useRef(0);
    const resolvedNik = useRef('');

    const identityMode = foreign ? IDENTITY_FOREIGN : IDENTITY_LOCAL;
    const hasEligibilityDetails = Boolean(dateOfBirth && gender);
    const eligibleRules = useMemo(
        () => eligibleRulesFor(event.categoryRules ?? [], dateOfBirth, gender, event.startDate),
        [event.categoryRules, event.startDate, dateOfBirth, gender],
    );

    useEffect(() => {
        if (hasEligibilityDetails) {
            const allowedRaces = new Set(eligibleRules.flatMap((rule) => rule.races ?? []));
            setRaces((current) => current.filter((race) => allowedRaces.has(race)));
        }
    }, [hasEligibilityDetails, eligibleRules]);

    const preview = useMemo(
        () => buildPreview({
            eligibleRules,
            selectedRaces: races,
            categoryStatuses: event.categoryStatuses ?? {},
            hasEligibilityDetails,
        }),
        [eligibleRules, races, event.categoryStatuses, hasEligibilityDetails],
    );

    useEffect(() => () => {
        requestId.current += 1;
    }, []);

    function clearLock() {
        resolvedNik.current = '';
        setLocked(false);
    }

    async function lookupNik(value) {
        const nik = value.trim();
        const current = ++requestId.current;

        try {
            const response = await fetch(routes.nikLookup, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': props.csrfToken,
                },
                body: JSON.stringify({ nik }),
            });
            const data = await response.json().catch(() => null);

            if (current !== requestId.current) return;

            if (!response.ok || !data?.valid) {
                resolvedNik.current = '';
                setLocked(false);
                setFeedback({ message: data?.message ?? 'NIK tidak dapat dibaca. Pastikan 16 digit sudah benar.', error: true });
                return;
            }

            resolvedNik.current = nik;
            setGender(data.gender);
            setDateOfBirth(data.date_of_birth);
            setLocked(true);
            if (!addressTouched.current && data.address_suggestion) {
                setAddress(data.address_suggestion);
            }
            const region = [data.district, data.regency, data.province].filter(Boolean).join(', ');
            setFeedback({
                message: region
                    ? `Wilayah terdaftar ${region}. Silakan lengkapi atau ubah pada biodata di bawah ini jika telah berpindah alamat KK.`
                    : '',
                error: false,
            });
        } catch {
            if (current !== requestId.current) return;
            resolvedNik.current = '';
            setLocked(false);
            setFeedback({ message: 'Gagal membaca NIK. Isi gender dan tanggal lahir secara manual.', error: true });
        }
    }

    function handleIdentityChange(value) {
        setIdentity(value);

        if (foreign) return;

        if (value.trim() !== resolvedNik.current) {
            resolvedNik.current = '';
            setGender('');
            setDateOfBirth('');
            setLocked(false);
            setFeedback({ message: '', error: false });
        }
    }

    function handleIdentityBlur() {
        if (foreign) return;

        const nik = identity.trim();
        if (!/^[0-9]{16}$/.test(nik)) {
            return;
        }

        if (nik === resolvedNik.current) return;

        setFeedback({ message: 'Membaca NIK…', error: false });
        void lookupNik(nik);
    }

    function handleForeignChange(value) {
        const nextForeign = value === '1';
        if (nextForeign !== foreign) {
            setIdentity('');
            resolvedNik.current = '';
            setLocked(false);
            setFeedback({ message: '', error: false });
        }
        setForeign(nextForeign);
    }

    function toggleRace(race, checked) {
        setRaces((current) => (checked
            ? [...current, race]
            : current.filter((item) => item !== race)));
    }

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    const allowedRaceSet = hasEligibilityDetails
        ? new Set(eligibleRules.flatMap((rule) => rule.races ?? []))
        : null;
    const hasOutsideObligation = (event.categoryRules ?? []).some((rule) => Boolean(rule.outside_obligation));

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="account-page account-page-login">
                <section className="account-intro">
                    <span className="account-eyebrow">PENDAFTARAN PESERTA</span>
                    <h1>{event.name}</h1>
                    <p>{event.dateRange} · {event.venue}, {event.venueAddress}</p>
                    {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}
                    <a className="account-back-link" href={routes.events}>Kembali ke daftar lomba</a>
                </section>

                {eventSponsor && (
                    <a className="sponsor-event-banner" href={eventSponsor.websiteUrl} target="_blank" rel="noopener noreferrer">
                        <img src={eventSponsor.logoUrl} alt={eventSponsor.name} />
                        <span>Didukung oleh <strong>{eventSponsor.name}</strong> · {eventSponsor.message}</span>
                    </a>
                )}

                <section className="account-card">
                    <div className="account-card-heading">
                        <span className="account-eyebrow">AKUN {props.user?.name}</span>
                        <h2>Biodata atlet</h2>
                        <p>KU (Kelompok Usia) baru ditetapkan setelah {event.isFree ? 'pendaftaran dikonfirmasi' : 'pembayaran dikonfirmasi'} oleh pemilik kejuaraan, berdasarkan tanggal lahir, gender, mata lomba, dan aturan KU. Setelah dikirim, data hanya dapat diubah pemilik kejuaraan.</p>
                    </div>

                    {validationErrors.length > 0 && (
                        <div className="account-errors" role="alert">
                            <strong>Periksa kembali data pendaftaran.</strong>
                            <ul>
                                {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                            </ul>
                        </div>
                    )}

                    <div className="event-payment-instructions">
                        <strong>{event.isFree ? 'Pendaftaran gratis' : 'Biaya & ketentuan pembayaran'}</strong>
                        <p>{event.fees}</p>
                        {event.hasPaymentAccount && (
                            <div className="event-payment-account">
                                <span>Rekening pembayaran</span>
                                {event.paymentBankName && <span>{event.paymentBankName}</span>}
                                <strong>{event.paymentAccountNumber}</strong>
                                {event.paymentAccountHolder && <span>a.n. {event.paymentAccountHolder}</span>}
                            </div>
                        )}
                        <small>
                            {event.isFree
                                ? 'Setelah mendaftar, konfirmasikan pendaftaran melalui WhatsApp pemilik event.'
                                : 'Setelah membayar sesuai ketentuan, unggah bukti pembayaran atau kirim konfirmasi melalui WhatsApp.'}
                        </small>
                    </div>

                    <form className="account-form athlete-registration-form" method="POST" action={routes.store}>
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        <label htmlFor="is_foreign_national">Kewarganegaraan
                            <select
                                id="is_foreign_national"
                                name="is_foreign_national"
                                value={foreign ? '1' : '0'}
                                onChange={(changeEvent) => handleForeignChange(changeEvent.target.value)}
                            >
                                <option value="0">Warga negara Indonesia (punya NIK)</option>
                                <option value="1">Warga negara lain (punya paspor)</option>
                            </select>
                        </label>

                        <label htmlFor="identity">
                            <span>{identityMode.label}</span>
                            <input
                                id="identity"
                                name={foreign ? 'passport_number' : 'nik'}
                                value={identity}
                                autoComplete="off"
                                maxLength={foreign ? 60 : 16}
                                inputMode={foreign ? 'text' : 'numeric'}
                                pattern={foreign ? undefined : '[0-9]{16}'}
                                minLength={foreign ? undefined : 16}
                                onChange={(changeEvent) => handleIdentityChange(changeEvent.target.value)}
                                onBlur={handleIdentityBlur}
                                required
                                aria-invalid={Boolean(errors.nik?.length || errors.passport_number?.length)}
                            />
                            <small className="field-hint">{identityMode.hint}</small>
                            {renderFieldError(foreign ? 'passport_number' : 'nik')}
                        </label>

                        <p className={`nik-feedback${feedback.error ? ' is-error' : ''}`} aria-live="polite" hidden={!feedback.message}>
                            {feedback.message}
                        </p>

                        {foreign && (
                            <label htmlFor="nationality">Negara asal
                                <input
                                    id="nationality"
                                    name="nationality"
                                    defaultValue={oldInput.nationality}
                                    maxLength={80}
                                    placeholder="Contoh: Singapura"
                                    required
                                    aria-invalid={Boolean(errors.nationality?.length)}
                                />
                                <small className="field-hint">Tulis nama negara asal yang tercantum pada paspor Anda.</small>
                                {renderFieldError('nationality')}
                            </label>
                        )}

                        <label htmlFor="participant_name">Nama lengkap
                            <input
                                id="participant_name"
                                name="participant_name"
                                defaultValue={oldInput.participant_name}
                                autoComplete="name"
                                maxLength="120"
                                required
                                aria-invalid={Boolean(errors.participant_name?.length)}
                            />
                            {renderFieldError('participant_name')}
                        </label>

                        <label htmlFor="nickname">Nama panggilan <span className="optional-label">opsional</span>
                            <input id="nickname" name="nickname" defaultValue={oldInput.nickname} maxLength="80" />
                            {renderFieldError('nickname')}
                        </label>

                        <label htmlFor="gender" className={locked ? 'is-locked' : undefined}>Jenis kelamin
                            <select
                                id="gender"
                                name="gender"
                                value={gender}
                                onChange={(changeEvent) => setGender(changeEvent.target.value)}
                                disabled={locked}
                                required
                            >
                                <option value="">Pilih jenis kelamin</option>
                                <option value="male">Laki-laki</option>
                                <option value="female">Perempuan</option>
                            </select>
                            <small className="field-hint">
                                {foreign
                                    ? 'Warga negara lain mengisi sendiri, karena tidak ada NIK. Pastikan sesuai dengan paspor Anda.'
                                    : 'Terisi otomatis dari NIK dan dikunci, karena jenis kelamin merupakan bagian dari NIK. Jika ada perbedaan, silakan periksa kembali NIK Anda.'}
                            </small>
                            {renderFieldError('gender')}
                        </label>

                        <label htmlFor="date_of_birth" className={locked ? 'is-locked' : undefined}>Tanggal lahir
                            <input
                                id="date_of_birth"
                                name="date_of_birth"
                                type="date"
                                value={dateOfBirth}
                                max={today}
                                onChange={(changeEvent) => setDateOfBirth(changeEvent.target.value)}
                                disabled={locked}
                                required
                            />
                            <small className="field-hint">
                                {foreign
                                    ? 'Warga negara lain diisi sendiri. Tanggal lahir ini yang menentukan KU (Kelompok Usia).'
                                    : 'Terisi otomatis dari NIK dan dikunci, karena tanggal lahir merupakan bagian dari NIK. Jika ada perbedaan, silakan periksa kembali NIK Anda.'}
                            </small>
                            {renderFieldError('date_of_birth')}
                        </label>

                        <label htmlFor="address">Alamat lengkap terbaru
                            <textarea
                                id="address"
                                name="address"
                                rows="3"
                                maxLength="1000"
                                autoComplete="street-address"
                                value={address}
                                onChange={(changeEvent) => {
                                    addressTouched.current = true;
                                    setAddress(changeEvent.target.value);
                                }}
                                required
                            />
                            <small className="field-hint">Terisi otomatis dari wilayah NIK bila NIK tersedia, dan tetap dapat disunting bila peserta berpindah domisili.</small>
                            {renderFieldError('address')}
                        </label>

                        <label htmlFor="guardian_name">Nama orang tua / wali
                            <input
                                id="guardian_name"
                                name="guardian_name"
                                defaultValue={oldInput.guardian_name}
                                maxLength="120"
                                required
                                aria-invalid={Boolean(errors.guardian_name?.length)}
                            />
                            {renderFieldError('guardian_name')}
                        </label>

                        <label htmlFor="whatsapp">WhatsApp yang bisa dihubungi
                            <input
                                id="whatsapp"
                                name="whatsapp"
                                type="tel"
                                autoComplete="tel"
                                defaultValue={oldInput.whatsapp}
                                maxLength="40"
                                required
                                aria-invalid={Boolean(errors.whatsapp?.length)}
                            />
                            {renderFieldError('whatsapp')}
                        </label>

                        <label htmlFor="club_name">Klub <span className="optional-label">opsional</span>
                            <input id="club_name" name="club_name" defaultValue={oldInput.club_name} maxLength="180" />
                            {renderFieldError('club_name')}
                        </label>

                        <p className={`category-assignment-preview${preview.assigned ? ' is-assigned' : ''}`} aria-live="polite">
                            {preview.text}
                        </p>

                        <fieldset className="role-options" data-category-type="paket">
                            <legend>Mata Lomba <span className="optional-label">(Pilih sesuai KU)</span></legend>
                            <small className="field-hint">Pilih mata lomba yang ingin diikuti. KU (Kelompok Usia), mata lomba paket (wajib), dan mata lomba di luar KU beserta harganya akan muncul otomatis setelah Anda mengisi jenis kelamin dan tanggal lahir.</small>
                            {event.races.map((race) => {
                                const allowed = allowedRaceSet === null || allowedRaceSet.has(race);

                                return (
                                    <label className="role-option" key={race} hidden={!allowed}>
                                        <input
                                            type="checkbox"
                                            name="races[]"
                                            value={race}
                                            checked={races.includes(race)}
                                            disabled={!allowed}
                                            onChange={(changeEvent) => toggleRace(race, changeEvent.target.checked)}
                                            required={races.length === 0}
                                        />
                                        <span><strong>{race}</strong></span>
                                    </label>
                                );
                            })}
                        </fieldset>
                        {renderFieldError('races')}

                        {hasOutsideObligation && (
                            <p className="field-hint" style={{ marginTop: '-8px' }}>
                                Mata lomba yang termasuk <strong>di luar KU</strong> (tambahan) dikenakan biaya per mata lomba terpisah dari harga paket. Rinciannya muncul di pratinjau KU setelah Anda memilih mata lomba.
                            </p>
                        )}

                        <button className="account-submit" type="submit">Kirim pendaftaran</button>
                    </form>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EventRegistrationPage;
