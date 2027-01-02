import { useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function PresetPicker({ name, label, options = [], custom, value, rows = 5, maxLength = 5000, required = true, hint, error, onChange }) {
    const currentLines = String(value ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
    const presetSet = new Set(options);
    const hasCustom = currentLines.some((line) => !presetSet.has(line));
    const [customOpen, setCustomOpen] = useState(hasCustom);

    function lines() {
        return String(value ?? '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
    }

    function toggleOption(option, checked) {
        const existing = lines();
        const manual = existing.filter((line) => !presetSet.has(line));
        const selected = options.filter((opt) => (opt === option ? checked : existing.includes(opt)));
        onChange([...selected, ...manual].join('\n'));
    }

    function toggleCustom(checked) {
        setCustomOpen(checked);
    }

    function handleTextarea(next) {
        onChange(next);
        const nextLines = next.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
        if (nextLines.some((line) => !presetSet.has(line))) {
            setCustomOpen(true);
        }
    }

    return (
        <div className="preset-picker">
            <span className="preset-picker-label">
                {label} {required && <span>*</span>}
            </span>

            {options.length > 0 && (
                <div className="preset-options" role="group" aria-label={`Pilihan cepat ${label}`}>
                    {options.map((option) => (
                        <label className="preset-option" key={option}>
                            <input
                                type="checkbox"
                                checked={currentLines.includes(option)}
                                onChange={(e) => toggleOption(option, e.target.checked)}
                            />
                            <span>{option}</span>
                        </label>
                    ))}
                </div>
            )}

            <label className="preset-option preset-option-custom">
                <input type="checkbox" checked={customOpen} onChange={(e) => toggleCustom(e.target.checked)} />
                <span>{custom}</span>
            </label>

            <div className="preset-custom-area" hidden={!customOpen}>
                <textarea
                    id={name}
                    name={name}
                    rows={rows}
                    maxLength={maxLength}
                    value={value}
                    onChange={(e) => handleTextarea(e.target.value)}
                    required={required}
                />
                {hint && <small className="field-hint">{hint}</small>}
                {error && <small className="field-error">{error}</small>}
            </div>

            <p className="preset-picker-note" hidden={customOpen}>
                Centang pilihan di atas, atau pilih “{custom}” untuk menulis sendiri, enter untuk menambahkan baris baru.
            </p>
        </div>
    );
}

function EventApplicationPage(props) {
    const {
        isEditing,
        isAdmin,
        event,
        tiers,
        presets,
        oldInput,
        errors,
        validationErrors,
        needsEmailVerification,
        today,
        routes,
        csrfToken,
    } = props;

    const [tier, setTier] = useState(oldInput.event_tier || tiers.full.value);
    const isAd = tier === tiers.advertisement.value;
    const [pickers, setPickers] = useState({
        regulations: oldInput.regulations,
        officials: oldInput.officials,
        venue_conditions: oldInput.venue_conditions,
        categories: oldInput.categories,
        races: oldInput.races,
        registration_info: oldInput.registration_info,
        fees: oldInput.fees,
        awards: oldInput.awards,
        force_majeure: oldInput.force_majeure,
        schedule: oldInput.schedule,
    });

    function setPicker(name, value) {
        setPickers((current) => ({ ...current, [name]: value }));
    }

    function fieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error">{message}</small> : null;
    }

    const action = isEditing ? routes.update : routes.store;

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="public-application-page event-form-page">
                <section className="event-form-heading">
                    <div>
                        <div className="account-eyebrow">
                            {!isEditing ? 'PENGAJUAN EVENT' : (isAdmin ? 'PENGELOLAAN ADMIN' : 'PENGELOLAAN EVENT')}
                        </div>
                        <h1>{isEditing ? `Edit ${event.name}` : 'Daftarkan event baru'}</h1>
                        <p className="page-subtitle">
                            {isEditing
                                ? `${isAdmin ? 'Perubahan disimpan langsung dari dasbor bersama.' : 'Perubahan akan dikirimkan ke Admin untuk ditinjau.'} Status event tidak berubah otomatis.`
                                : 'Isi informasi event secara lengkap. Event hanya akan ditampilkan setelah disetujui Admin.'}
                        </p>
                    </div>
                    <a className="form-back-link" href={routes.back}>{isEditing ? 'Kembali ke dasbor' : 'Kembali ke daftar lomba'}</a>
                    <a className="form-back-link" href={routes.bladeForm}>Buka tampilan lengkap (Blade)</a>
                </section>

                {needsEmailVerification && (
                    <div className="form-example-notice" role="status">
                        <span className="notice-icon">!</span>
                        <p><strong>Verifikasi email diperlukan.</strong> Periksa kotak masuk Anda dan verifikasi alamat email sebelum mengajukan event.</p>
                        <form method="POST" action={routes.verificationResend}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <button className="inline-action" type="submit">Kirim ulang verifikasi</button>
                        </form>
                    </div>
                )}

                {isEditing && (
                    <div className="form-example-notice" role="status">
                        <span className="notice-icon">i</span>
                        <p>
                            <strong>Status saat ini: {event.statusLabel}.</strong>
                            {!isAdmin && ' Admin menerima notifikasi setiap kali Anda menyimpan perubahan.'}
                        </p>
                    </div>
                )}

                {validationErrors.length > 0 && (
                    <div className="form-errors" role="alert">
                        <strong>Lengkapi atau perbaiki informasi berikut:</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <form className="event-form" method="POST" action={action}>
                    <input type="hidden" name="_token" value={csrfToken} />
                    {isEditing && <input type="hidden" name="_method" value="PUT" />}

                    <section className="form-section event-tier-section">
                        <div className="form-section-heading">
                            <span className="form-step">00</span>
                            <div>
                                <h2>Paket event</h2>
                                <p>Pilih cara event ini ditampilkan dan dikelola di Inlinesia.</p>
                            </div>
                        </div>
                        <div className="form-fields">
                            <div className="form-field form-field-full">
                                <div className="tier-options">
                                    {Object.entries(tiers).map(([key, tierItem]) => (
                                        <label className="tier-option" key={key}>
                                            <input
                                                type="radio"
                                                name="event_tier"
                                                value={tierItem.value}
                                                checked={tier === tierItem.value}
                                                onChange={() => setTier(tierItem.value)}
                                            />
                                            <span>
                                                <strong>{tierItem.label}</strong>
                                                <small>
                                                    {tierItem.description}
                                                    {key === 'full' && (
                                                        <>
                                                            {' '}Rincian tarif dan pembayaran manual ada di{' '}
                                                            <a href={routes.license} target="_blank" rel="noopener noreferrer">halaman lisensi</a>.
                                                        </>
                                                    )}
                                                </small>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                                {fieldError('event_tier')}
                            </div>
                        </div>
                    </section>

                    <section className="form-section">
                        <div className="form-section-heading">
                            <span className="form-step">01</span>
                            <div>
                                <h2>Identitas event</h2>
                                <p>Nama, tanggal, lokasi, serta jenis penyelenggaraan.</p>
                            </div>
                        </div>
                        <div className="form-fields">
                            <div className="form-field form-field-full">
                                <label htmlFor="name">Nama event <span>*</span></label>
                                <input id="name" name="name" defaultValue={oldInput.name} maxLength={180} required />
                                {fieldError('name')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="start_date">Tanggal mulai <span>*</span></label>
                                <input id="start_date" name="start_date" type="date" defaultValue={oldInput.start_date} min={today} required />
                                {fieldError('start_date')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="end_date">Tanggal selesai <span>*</span></label>
                                <input id="end_date" name="end_date" type="date" defaultValue={oldInput.end_date} min={today} required />
                                {fieldError('end_date')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="scale">Skala event <span>*</span></label>
                                <input id="scale" name="scale" defaultValue={oldInput.scale} placeholder="Kota, provinsi, nasional" maxLength={120} required />
                                {fieldError('scale')}
                            </div>
                            {!isAd && (
                                <div className="form-field">
                                    <label htmlFor="registration_deadline">
                                        Batas pendaftaran {!isEditing && <span>*</span>}
                                    </label>
                                    <input
                                        id="registration_deadline"
                                        name="registration_deadline"
                                        type="date"
                                        defaultValue={oldInput.registration_deadline}
                                        min={today}
                                        required={!isEditing}
                                    />
                                    {fieldError('registration_deadline')}
                                </div>
                            )}
                            <div className="form-field">
                                <label htmlFor="venue">Nama venue <span>*</span></label>
                                <input id="venue" name="venue" defaultValue={oldInput.venue} maxLength={180} required />
                                {fieldError('venue')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="venue_address">Alamat lengkap venue <span>*</span></label>
                                <input id="venue_address" name="venue_address" defaultValue={oldInput.venue_address} maxLength={1000} required />
                                {fieldError('venue_address')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="google_maps_link">Tautan Google Maps <span className="optional-label">opsional</span></label>
                                <input
                                    id="google_maps_link"
                                    name="google_maps_link"
                                    type="url"
                                    defaultValue={oldInput.google_maps_link}
                                    maxLength="2048"
                                    placeholder="https://maps.app.goo.gl/..."
                                    autoComplete="url"
                                />
                                <small className="field-hint">Jika diisi, tautan lokasi akan muncul pada kartu event dan membuka Google Maps.</small>
                                {fieldError('google_maps_link')}
                            </div>
                            {isAd && (
                                <div className="form-field form-field-full">
                                    <label htmlFor="short_description">Deskripsi singkat event <span>*</span></label>
                                    <textarea
                                        id="short_description"
                                        name="short_description"
                                        rows="3"
                                        maxLength="500"
                                        defaultValue={oldInput.short_description}
                                        placeholder="Ringkasan singkat kejuaraan untuk tampil di halaman Jelajahi kejuaraan."
                                        required
                                    />
                                    <small className="field-hint">Hanya dipakai paket Gratis — Iklan event. Maksimal 500 karakter.</small>
                                    {fieldError('short_description')}
                                </div>
                            )}
                            <div className="form-field">
                                <label htmlFor="organizer_whatsapp">WhatsApp pengelola kejuaraan <span>*</span></label>
                                <input
                                    id="organizer_whatsapp"
                                    name="organizer_whatsapp"
                                    type="tel"
                                    defaultValue={oldInput.organizer_whatsapp}
                                    autoComplete="tel"
                                    maxLength="40"
                                    placeholder="08xx atau +62xx"
                                    pattern="\\+?[0-9\\s().-]{8,40}"
                                    required
                                />
                                <small className="field-hint">Nomor ini ditampilkan pada informasi kejuaraan dan menjadi tujuan konfirmasi melalui WhatsApp.</small>
                                {fieldError('organizer_whatsapp')}
                            </div>
                            <div className="form-field">
                                <label htmlFor="whatsapp_group_link">Tautan grup WhatsApp tanya jawab <span className="optional-label">opsional</span></label>
                                <input
                                    id="whatsapp_group_link"
                                    name="whatsapp_group_link"
                                    type="url"
                                    defaultValue={oldInput.whatsapp_group_link}
                                    maxLength="500"
                                    placeholder="https://chat.whatsapp.com/..."
                                    autoComplete="off"
                                />
                                <small className="field-hint">Isi undangan grup WA panitia. Tautan akan muncul sebagai tombol “Gabung grup WA” pada kartu event. Kosongkan bila belum ada grup.</small>
                                {fieldError('whatsapp_group_link')}
                            </div>
                        </div>
                    </section>

                    {!isAd && (
                        <>
                            <section className="form-section">
                                <div className="form-section-heading">
                                    <span className="form-step">01b</span>
                                    <div>
                                        <h2>Persyaratan pembatalan</h2>
                                        <p>Atur apakah peserta boleh mengajukan pembatalan dan syarat yang harus dipenuhi.</p>
                                    </div>
                                </div>
                                <div className="form-fields">
                                    <div className="form-field form-field-full">
                                        <label htmlFor="cancellation_allowed">Pengajuan pembatalan peserta</label>
                                        <select id="cancellation_allowed" name="cancellation_allowed" defaultValue={oldInput.cancellation_allowed} required>
                                            <option value="1">Diperbolehkan dengan persyaratan</option>
                                            <option value="0">Tidak diperolehkan</option>
                                        </select>
                                        <small className="field-hint">Bila tidak diperolehkan, tombol pembatalan tidak ditampilkan ke peserta.</small>
                                        {fieldError('cancellation_allowed')}
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="cancellation_min_days">Minimal hari sebelum event <span className="optional-label">opsional</span></label>
                                        <input
                                            id="cancellation_min_days"
                                            name="cancellation_min_days"
                                            type="number"
                                            min="0"
                                            max="365"
                                            defaultValue={oldInput.cancellation_min_days ?? ''}
                                            placeholder="Contoh: 3"
                                        />
                                        <small className="field-hint">Kosongkan bila tidak ada batas minimal hari.</small>
                                        {fieldError('cancellation_min_days')}
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="cancellation_deadline">Batas tanggal pengajuan <span className="optional-label">opsional</span></label>
                                        <input id="cancellation_deadline" name="cancellation_deadline" type="date" defaultValue={oldInput.cancellation_deadline} />
                                        <small className="field-hint">Setelah tanggal ini tombol pembatalan disembunyikan.</small>
                                        {fieldError('cancellation_deadline')}
                                    </div>
                                </div>
                            </section>

                            <section className="form-section">
                                <div className="form-section-heading">
                                    <span className="form-step">02</span>
                                    <div>
                                        <h2>Teknis pertandingan</h2>
                                        <p>Peraturan, official, dan kondisi lokasi.</p>
                                    </div>
                                </div>
                                <div className="form-fields">
                                    <div className="form-field">
                                        <PresetPicker
                                            name="regulations"
                                            label="Peraturan pertandingan"
                                            rows={4}
                                            maxLength={5000}
                                            value={pickers.regulations}
                                            options={presets.regulations.options}
                                            custom={presets.regulations.custom}
                                            error={errors.regulations?.[0]}
                                            onChange={(value) => setPicker('regulations', value)}
                                        />
                                    </div>
                                    <div className="form-field">
                                        <PresetPicker
                                            name="officials"
                                            label="Official pertandingan"
                                            rows={4}
                                            maxLength={2000}
                                            value={pickers.officials}
                                            options={presets.officials.options}
                                            custom={presets.officials.custom}
                                            error={errors.officials?.[0]}
                                            onChange={(value) => setPicker('officials', value)}
                                        />
                                    </div>
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="venue_conditions"
                                            label="Kondisi venue dan lintasan"
                                            rows={3}
                                            maxLength={2000}
                                            value={pickers.venue_conditions}
                                            options={presets.venue_conditions.options}
                                            custom={presets.venue_conditions.custom}
                                            error={errors.venue_conditions?.[0]}
                                            onChange={(value) => setPicker('venue_conditions', value)}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="form-section">
                                <div className="form-section-heading">
                                    <span className="form-step">03</span>
                                    <div>
                                        <h2>KU (Kelompok Usia) &amp; nomor lomba</h2>
                                        <p>Tulis satu pilihan per baris. Rentang usia tiap KU diatur di halaman pengaturan KU.</p>
                                    </div>
                                </div>
                                <div className="form-fields">
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="categories"
                                            label="KU (Kelompok Usia) peserta"
                                            rows={6}
                                            maxLength={5000}
                                            value={pickers.categories}
                                            options={presets.categories.options}
                                            custom={presets.categories.custom}
                                            hint="Contoh: Beginner putra/putri."
                                            error={errors.categories?.[0]}
                                            onChange={(value) => setPicker('categories', value)}
                                        />
                                    </div>
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="races"
                                            label="Mata lomba"
                                            rows={5}
                                            maxLength={5000}
                                            value={pickers.races}
                                            options={presets.races.options}
                                            custom={presets.races.custom}
                                            hint="Contoh: Classic Slalom, Speed Slalom, Skate Cross."
                                            error={errors.races?.[0]}
                                            onChange={(value) => setPicker('races', value)}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="form-section">
                                <div className="form-section-heading">
                                    <span className="form-step">04</span>
                                    <div>
                                        <h2>Pendaftaran &amp; hadiah</h2>
                                        <p>Informasi yang akan dibaca calon peserta.</p>
                                    </div>
                                </div>
                                <div className="form-fields">
                                    <div className="form-field">
                                        <PresetPicker
                                            name="registration_info"
                                            label="Informasi pendaftaran"
                                            rows={5}
                                            maxLength={5000}
                                            value={pickers.registration_info}
                                            options={presets.registration_info.options}
                                            custom={presets.registration_info.custom}
                                            error={errors.registration_info?.[0]}
                                            onChange={(value) => setPicker('registration_info', value)}
                                        />
                                    </div>
                                    <div className="form-field">
                                        <PresetPicker
                                            name="fees"
                                            label="Biaya & ketentuan pembayaran"
                                            rows={5}
                                            maxLength={5000}
                                            value={pickers.fees}
                                            options={presets.fees.options}
                                            custom={presets.fees.custom}
                                            error={errors.fees?.[0]}
                                            onChange={(value) => setPicker('fees', value)}
                                        />
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="is_free">Jenis biaya pendaftaran <span>*</span></label>
                                        <select id="is_free" name="is_free" defaultValue={oldInput.is_free} required>
                                            <option value="0">Berbayar</option>
                                            <option value="1">Gratis</option>
                                        </select>
                                        {fieldError('is_free')}
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="payment_bank_name">Nama bank <span className="optional-label">opsional</span></label>
                                        <input id="payment_bank_name" name="payment_bank_name" defaultValue={oldInput.payment_bank_name} maxLength={80} placeholder="BCA, Mandiri, BNI" autoComplete="off" />
                                        {fieldError('payment_bank_name')}
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="payment_account_number">Nomor rekening pembayaran <span className="optional-label">opsional</span></label>
                                        <input
                                            id="payment_account_number"
                                            name="payment_account_number"
                                            type="tel"
                                            defaultValue={oldInput.payment_account_number}
                                            maxLength={60}
                                            inputMode="numeric"
                                            autoComplete="off"
                                            placeholder="1234567890"
                                            pattern="[0-9][0-9\\s.-]{5,59}"
                                        />
                                        <small className="field-hint">Ditampilkan ke peserta di halaman pendaftaran. Kosongkan bila pembayaran dikonfirmasi lewat WhatsApp.</small>
                                        {fieldError('payment_account_number')}
                                    </div>
                                    <div className="form-field">
                                        <label htmlFor="payment_account_holder">Atas nama pemilik rekening <span className="optional-label">opsional</span></label>
                                        <input id="payment_account_holder" name="payment_account_holder" defaultValue={oldInput.payment_account_holder} maxLength={120} autoComplete="off" />
                                        {fieldError('payment_account_holder')}
                                    </div>
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="awards"
                                            label="Hadiah / penghargaan"
                                            rows={3}
                                            maxLength={3000}
                                            value={pickers.awards}
                                            options={presets.awards.options}
                                            custom={presets.awards.custom}
                                            error={errors.awards?.[0]}
                                            onChange={(value) => setPicker('awards', value)}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="form-section">
                                <div className="form-section-heading">
                                    <span className="form-step">05</span>
                                    <div>
                                        <h2>Ketentuan &amp; jadwal</h2>
                                        <p>Jelaskan keadaan kahar dan susunan kegiatan.</p>
                                    </div>
                                </div>
                                <div className="form-fields">
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="force_majeure"
                                            label="Keadaan kahar"
                                            rows={4}
                                            maxLength={5000}
                                            value={pickers.force_majeure}
                                            options={presets.force_majeure.options}
                                            custom={presets.force_majeure.custom}
                                            error={errors.force_majeure?.[0]}
                                            onChange={(value) => setPicker('force_majeure', value)}
                                        />
                                    </div>
                                    <div className="form-field form-field-full">
                                        <PresetPicker
                                            name="schedule"
                                            label="Jadwal"
                                            rows={6}
                                            maxLength={8000}
                                            value={pickers.schedule}
                                            options={presets.schedule.options}
                                            custom={presets.schedule.custom}
                                            hint="Satu agenda per baris."
                                            error={errors.schedule?.[0]}
                                            onChange={(value) => setPicker('schedule', value)}
                                        />
                                    </div>
                                </div>
                            </section>
                        </>
                    )}

                    <div className="event-form-actions public-application-actions">
                        <p>
                            {isEditing
                                ? 'Setelah disimpan, Admin menerima notifikasi untuk meninjau kembali pengajuan Anda.'
                                : <>Pengajuan akan berstatus <strong>menunggu persetujuan</strong> dan belum terlihat publik.</>}
                        </p>
                        <div>
                            <a className="form-cancel-button" href={routes.back}>Batal</a>
                            <button className="button button-primary" type="submit">{isEditing ? 'Simpan perubahan' : 'Kirim pengajuan'}</button>
                        </div>
                    </div>
                </form>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EventApplicationPage;
