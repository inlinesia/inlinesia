import { useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function SponsorEventPage(props) {
    const { packages, events, oldInput, errors, validationErrors } = props;
    const packageKeys = Object.keys(packages);
    const [selectedPackage, setSelectedPackage] = useState(oldInput.package || packageKeys[0]);
    const [selectedEventId, setSelectedEventId] = useState(oldInput.event_id || '');
    const selectedPackageDetail = packages[selectedPackage] || packages[packageKeys[0]];
    const price = new Intl.NumberFormat('id-ID').format(selectedPackageDetail.price);

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    function renderTextField({ name, label, type = 'text', wrapperClassName = '', ...attributes }) {
        return (
            <div className={`form-field ${wrapperClassName}`.trim()}>
                <label htmlFor={name}>{label} <span>*</span></label>
                <input
                    id={name}
                    name={name}
                    type={type}
                    defaultValue={oldInput[name]}
                    aria-invalid={Boolean(errors[name]?.length)}
                    aria-describedby={errors[name]?.length ? `${name}-error` : undefined}
                    {...attributes}
                    required
                />
                {renderFieldError(name)}
            </div>
        );
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="profile-page sponsor-form-page">
                <header className="event-form-heading">
                    <div>
                        <span className="account-eyebrow">KERJA SAMA SPONSOR</span>
                        <h1>Sponsor event Inlinesia</h1>
                        <p className="page-subtitle">Dukung sebuah kejuaraan tertentu. Pilih event dan paket, isi data brand, lalu kirim pengajuan untuk ditinjau Admin.</p>
                    </div>
                    <a className="form-back-link" href={props.routes.home}>Kembali ke beranda</a>
                </header>

                <section className="account-card">
                    <div className="account-card-heading">
                        <span className="account-eyebrow">PENGAJUAN SPONSOR EVENT</span>
                        <h2>Formulir sponsor event</h2>
                        <p>Tarif dihitung per event. Jika Anda membuka formulir dari tautan event tertentu, pilihan event sudah terisi otomatis.</p>
                    </div>

                    {props.statusMessage && (
                        <div className="account-status" role="status">{props.statusMessage}</div>
                    )}

                    {validationErrors.length > 0 && (
                        <div className="account-errors" role="alert">
                            <strong>Periksa kembali data Anda.</strong>
                            <ul>
                                {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                            </ul>
                        </div>
                    )}

                    <form className="account-form sponsor-form" method="POST" action={props.routes.store} encType="multipart/form-data">
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        <div className="form-fields">
                            <div className="form-field form-field-full">
                                <label htmlFor="event_id">Event yang didukung <span>*</span></label>
                                <select
                                    id="event_id"
                                    name="event_id"
                                    defaultValue={oldInput.event_id}
                                    required
                                    aria-invalid={Boolean(errors.event_id?.length)}
                                    aria-describedby={errors.event_id?.length ? 'event_id-error' : undefined}
                                >
                                    <option value="">Pilih event</option>
                                    {events.map((event) => (
                                        <option key={event.id} value={event.id}>{event.name}</option>
                                    ))}
                                    {oldInput.event_id && !events.some((event) => String(event.id) === oldInput.event_id) && (
                                        <option value={oldInput.event_id} selected>Event #{oldInput.event_id}</option>
                                    )}
                                </select>
                                <small className="field-hint">Event hanya dapat disponsori setelah disetujui Admin.</small>
                                {renderFieldError('event_id')}
                            </div>
                        </div>

                        <fieldset className="form-field sponsor-package-field">
                            <legend>Paket sponsor <span>*</span></legend>
                            <div className="sponsor-package-options">
                                {Object.entries(packages).map(([value, detail]) => (
                                    <label className="sponsor-package-option" key={value}>
                                        <input
                                            type="radio"
                                            name="package"
                                            value={value}
                                            checked={selectedPackage === value}
                                            onChange={() => setSelectedPackage(value)}
                                            required
                                        />
                                        <span>
                                            <strong>{detail.label}</strong>
                                            <small>{detail.priceLabel} — {detail.benefit}</small>
                                        </span>
                                    </label>
                                ))}
                            </div>
                            <p className="sponsor-price-note" aria-live="polite">
                                Estimasi tarif: <strong>Rp {price}</strong> per event
                            </p>
                            {renderFieldError('package')}
                        </fieldset>

                        <div className="form-fields">
                            {renderTextField({
                                name: 'brand_name',
                                label: 'Nama brand',
                                maxLength: 120,
                                placeholder: 'Nama brand atau perusahaan',
                                autoComplete: 'organization',
                                autoFocus: true,
                            })}
                            {renderTextField({
                                name: 'contact_name',
                                label: 'Nama kontak',
                                maxLength: 120,
                                placeholder: 'Nama penanggung jawab',
                                autoComplete: 'name',
                            })}
                            {renderTextField({
                                name: 'phone',
                                label: 'Nomor WhatsApp',
                                type: 'tel',
                                maxLength: 40,
                                placeholder: '08xx xxxx xxxx',
                                autoComplete: 'tel',
                                pattern: '\\+?[0-9\\s().-]{8,40}',
                            })}
                            {renderTextField({
                                name: 'email',
                                label: 'Email',
                                type: 'email',
                                maxLength: 255,
                                placeholder: 'nama@perusahaan.com',
                                autoComplete: 'email',
                            })}
                            {renderTextField({
                                name: 'website_url',
                                label: 'Tautan website brand',
                                type: 'url',
                                maxLength: 500,
                                placeholder: 'https://...',
                                autoComplete: 'url',
                                wrapperClassName: 'form-field-full',
                            })}
                            <div className="form-field form-field-full">
                                <label htmlFor="logo">Logo brand <span>*</span></label>
                                <input
                                    id="logo"
                                    name="logo"
                                    type="file"
                                    accept="image/*"
                                    required
                                    aria-invalid={Boolean(errors.logo?.length)}
                                    aria-describedby={errors.logo?.length ? 'logo-error' : undefined}
                                />
                                <small className="field-hint">Unggah berkas gambar (PNG, JPG, atau WebP). Logo akan ditampilkan sesuai paket yang dipilih.</small>
                                {renderFieldError('logo')}
                            </div>
                            <div className="form-field form-field-full">
                                <label htmlFor="message">Pesan / catatan <span>*</span></label>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows="4"
                                    maxLength="500"
                                    placeholder="Ceritakan brand Anda dan harapan kerja sama."
                                    defaultValue={oldInput.message}
                                    required
                                    aria-invalid={Boolean(errors.message?.length)}
                                    aria-describedby={errors.message?.length ? 'message-error' : undefined}
                                />
                                {renderFieldError('message')}
                            </div>
                        </div>

                        <label className="form-field sponsor-agreement">
                            <input
                                type="checkbox"
                                name="agreement"
                                value="1"
                                defaultChecked={Boolean(oldInput.agreement)}
                                required
                                aria-invalid={Boolean(errors.agreement?.length)}
                                aria-describedby={errors.agreement?.length ? 'agreement-error' : undefined}
                            />
                            <span>Saya menyetujui penggunaan nama dan logo brand pada event yang dipilih sesuai paket sponsor. <span>*</span></span>
                        </label>
                        {renderFieldError('agreement')}

                        <p className="sponsor-payment-note"><strong>Pembayaran dikonfirmasi manual lewat WhatsApp.</strong> Setelah pengajuan disetujui Admin, kami menghubungi nomor WhatsApp di atas untuk mengonfirmasi paket, tarif, dan pembayaran.</p>

                        <button className="account-submit" type="submit">Kirim pengajuan sponsor</button>
                    </form>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default SponsorEventPage;
