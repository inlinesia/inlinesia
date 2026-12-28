import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function DirectoryClubPage(props) {
    const { oldInput, errors, validationErrors, routes } = props;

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
                        <h1>Daftar club</h1>
                        <p>Klub yang terdaftar akan muncul di direktori bersama kontak pengelolanya, sehingga orang yang ingin bergabung atau berpindah klub bisa menghubungi langsung.</p>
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
                    <form method="POST" action={routes.store} className="account-form">
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        {renderTextField({
                            name: 'name',
                            label: 'Nama club',
                            maxLength: 180,
                            placeholder: 'Contoh: Skate House Kediri',
                            autoComplete: 'organization',
                            autoFocus: true,
                        })}
                        {renderTextField({
                            name: 'city',
                            label: 'Kota',
                            optional: true,
                            maxLength: 120,
                            placeholder: 'Contoh: Kediri',
                            autoComplete: 'address-level2',
                        })}
                        {renderTextField({
                            name: 'contact_name',
                            label: 'Nama pengelola / kontak',
                            maxLength: 120,
                            placeholder: 'Nama penanggung jawab',
                            autoComplete: 'name',
                        })}
                        {renderTextField({
                            name: 'contact_phone',
                            label: 'Nomor WhatsApp',
                            type: 'tel',
                            maxLength: 40,
                            placeholder: '08xx xxxx xxxx',
                            autoComplete: 'tel',
                            pattern: '\\+?[0-9\\s().-]{8,40}',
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

                        <button className="account-submit" type="submit">Simpan club</button>
                    </form>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default DirectoryClubPage;
