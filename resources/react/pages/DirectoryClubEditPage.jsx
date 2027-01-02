import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function DirectoryClubEditPage(props) {
    const { club, oldInput, errors, validationErrors, routes } = props;

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    function renderTextField({ name, label, optional = false, type = 'text', wrapperClassName = '', ...attributes }) {
        return (
            <div className={`form-field ${wrapperClassName}`.trim()}>
                <label htmlFor={name}>
                    {label} {optional ? <span className="optional-label">opsional</span> : <span>*</span>}
                </label>
                <input
                    id={name}
                    name={name}
                    type={type}
                    defaultValue={oldInput[name]}
                    aria-invalid={Boolean(errors[name]?.length)}
                    aria-describedby={errors[name]?.length ? `${name}-error` : undefined}
                    {...attributes}
                    required={!optional}
                />
                {renderFieldError(name)}
            </div>
        );
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page public-directory">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">DIREKTORI INLINESIA</span>
                        <h1>Ubah {club.name}</h1>
                        <p>Kontak yang Anda isi di halaman ini bisa dilihat siapa pun yang membuka direktori. Kosongkan kolom kontak bila klub belum mau dihubungi lewat sini.</p>
                    </div>
                    <a className="account-edit-link" href={routes.directory}>Kembali ke direktori</a>
                </header>

                {validationErrors.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Data klub belum dapat disimpan.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <section className="account-table-card">
                    <form method="POST" action={routes.update} className="account-form" encType="multipart/form-data">
                        <input type="hidden" name="_token" value={props.csrfToken} />
                        <input type="hidden" name="_method" value="PATCH" />

                        {renderTextField({
                            name: 'name',
                            label: 'Nama club',
                            maxLength: 180,
                            placeholder: 'Contoh: Skate House Kediri',
                            autoComplete: 'organization',
                            autoFocus: true,
                        })}
                        <div className="form-field form-field-full">
                            <label htmlFor="logo">Logo club <span className="optional-label">opsional</span></label>
                            {club.logoUrl && <img className="club-logo-preview" src={club.logoUrl} alt={`Logo ${club.name}`} />}
                            <input
                                id="logo"
                                name="logo"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                aria-invalid={Boolean(errors.logo?.length)}
                                aria-describedby={errors.logo?.length ? 'logo-error' : undefined}
                            />
                            <small className="field-hint">Format JPG, PNG, atau WEBP; maksimal 2 MB. Logo tampil di direktori publik.</small>
                            {renderFieldError('logo')}
                        </div>
                        {renderTextField({
                            name: 'city',
                            label: 'Kota / Kabupaten',
                            optional: true,
                            maxLength: 120,
                            placeholder: 'Contoh: Kediri',
                            autoComplete: 'address-level2',
                        })}
                        {renderTextField({
                            name: 'contact_name',
                            label: 'Nama pengelola / kontak',
                            optional: true,
                            maxLength: 120,
                            placeholder: 'Contoh: Coach Anwar',
                            autoComplete: 'name',
                        })}
                        {renderTextField({
                            name: 'contact_phone',
                            label: 'Nomor WhatsApp',
                            optional: true,
                            type: 'tel',
                            maxLength: 40,
                            placeholder: 'Contoh: 081234567890',
                            autoComplete: 'tel',
                        })}
                        {renderTextField({
                            name: 'contact_email',
                            label: 'Email',
                            optional: true,
                            type: 'email',
                            maxLength: 180,
                            placeholder: 'nama@klub.com',
                            autoComplete: 'email',
                        })}
                        <div className="form-field form-field-full">
                            <label htmlFor="description">Ceritakan singkat klub <span className="optional-label">opsional</span></label>
                            <textarea
                                id="description"
                                name="description"
                                rows="3"
                                maxLength="1000"
                                placeholder="Lokasi latihan, jadwal rutin, atau hal lain yang perlu diketahui calon atlet."
                                defaultValue={oldInput.description}
                                aria-invalid={Boolean(errors.description?.length)}
                                aria-describedby={errors.description?.length ? 'description-error' : undefined}
                            />
                            {renderFieldError('description')}
                        </div>

                        <button className="account-submit" type="submit">Simpan perubahan</button>
                    </form>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default DirectoryClubEditPage;
