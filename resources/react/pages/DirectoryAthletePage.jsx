import { useEffect, useRef, useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

const IDENTITY_LOCAL = {
    label: 'NIK',
    hint: '16 digit. Wilayah, jenis kelamin, dan tanggal lahir akan terisi otomatis.',
};
const IDENTITY_FOREIGN = {
    label: 'Nomor paspor',
    hint: 'Nomor paspor sesuai dokumen yang Anda miliki. Tanpa NIK, jenis kelamin dan tanggal lahir diisi sendiri di bawah.',
};

function DirectoryAthletePage(props) {
    const { clubs, oldInput, errors, validationErrors, routes, today } = props;
    const isForeign = oldInput.is_foreign_national === '1';

    const [foreign, setForeign] = useState(isForeign);
    const [identity, setIdentity] = useState(isForeign ? oldInput.passport_number : oldInput.nik);
    const [gender, setGender] = useState(oldInput.gender);
    const [dateOfBirth, setDateOfBirth] = useState(oldInput.date_of_birth);
    const [address, setAddress] = useState(oldInput.address);
    const [locked, setLocked] = useState(!isForeign && oldInput.gender !== '' && oldInput.date_of_birth !== '');
    const [feedback, setFeedback] = useState({ message: '', error: false });

    const addressTouched = useRef(oldInput.address.trim() !== '');
    const requestId = useRef(0);
    const resolvedNik = useRef('');

    const identityMode = foreign ? IDENTITY_FOREIGN : IDENTITY_LOCAL;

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

        if (foreign) {
            return;
        }

        if (value.trim() !== resolvedNik.current) {
            resolvedNik.current = '';
            setGender('');
            setDateOfBirth('');
            setLocked(false);
            setFeedback({ message: '', error: false });
        }
    }

    function handleIdentityBlur() {
        if (foreign) {
            return;
        }

        const nik = identity.trim();
        if (!/^[0-9]{16}$/.test(nik)) {
            if (resolvedNik.current === '' && locked) {
                setLocked(false);
            }
            return;
        }

        if (nik === resolvedNik.current) {
            return;
        }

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

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page public-directory">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">DIREKTORI INLINESIA</span>
                        <h1>Daftar peserta</h1>
                        <p>Isi sekali saja, lalu pakai lagi setiap kali mendaftar lomba. Data ini tidak bergantung pada event mana pun, jadi tetap tersimpan walau sedang tidak ada lomba yang dibuka.</p>
                    </div>
                    <a className="account-edit-link" href={routes.directory}>Kembali ke direktori</a>
                </header>

                {validationErrors.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Data peserta belum dapat disimpan.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <section className="account-table-card">
                    <form className="account-form athlete-registration-form" method="POST" action={routes.store}>
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        <label htmlFor="is_foreign_national">Kewarganegaraan
                            <select
                                id="is_foreign_national"
                                name="is_foreign_national"
                                value={foreign ? '1' : '0'}
                                onChange={(event) => handleForeignChange(event.target.value)}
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
                                onChange={(event) => handleIdentityChange(event.target.value)}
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
                                {renderFieldError('nationality')}
                            </label>
                        )}

                        <label htmlFor="name">Nama lengkap
                            <input
                                id="name"
                                name="name"
                                defaultValue={oldInput.name}
                                maxLength={120}
                                required
                                aria-invalid={Boolean(errors.name?.length)}
                            />
                            {renderFieldError('name')}
                        </label>

                        <label htmlFor="gender" className={locked ? 'is-locked' : undefined}>Jenis kelamin
                            <select
                                id="gender"
                                name="gender"
                                value={gender}
                                onChange={(event) => setGender(event.target.value)}
                                disabled={locked}
                                required
                            >
                                <option value="">Pilih jenis kelamin</option>
                                <option value="male">Laki-laki</option>
                                <option value="female">Perempuan</option>
                            </select>
                            <small className="field-hint">{foreign ? 'Warga negara lain mengisi sendiri, karena tidak ada NIK.' : 'Terisi otomatis dari NIK dan dikunci.'}</small>
                            {renderFieldError('gender')}
                        </label>

                        <label htmlFor="date_of_birth" className={locked ? 'is-locked' : undefined}>Tanggal lahir
                            <input
                                id="date_of_birth"
                                name="date_of_birth"
                                type="date"
                                value={dateOfBirth}
                                max={today}
                                onChange={(event) => setDateOfBirth(event.target.value)}
                                disabled={locked}
                                required
                            />
                            <small className="field-hint">{foreign ? 'Tanggal lahir ini yang menentukan KU (Kelompok Usia) saat mendaftar lomba.' : 'Terisi otomatis dari NIK dan dikunci.'}</small>
                            {renderFieldError('date_of_birth')}
                        </label>

                        <label htmlFor="address">Alamat <span className="optional-label">opsional</span>
                            <textarea
                                id="address"
                                name="address"
                                rows="2"
                                maxLength="1000"
                                value={address}
                                onChange={(event) => {
                                    addressTouched.current = true;
                                    setAddress(event.target.value);
                                }}
                            />
                            {renderFieldError('address')}
                        </label>

                        <label htmlFor="phone">Nomor WhatsApp
                            <input
                                id="phone"
                                name="phone"
                                type="tel"
                                defaultValue={oldInput.phone}
                                maxLength="40"
                                required
                                aria-invalid={Boolean(errors.phone?.length)}
                            />
                            {renderFieldError('phone')}
                        </label>

                        <label htmlFor="guardian_name">Nama orang tua / wali <span className="optional-label">opsional</span>
                            <input id="guardian_name" name="guardian_name" defaultValue={oldInput.guardian_name} maxLength="120" />
                            {renderFieldError('guardian_name')}
                        </label>

                        <label htmlFor="club_id">Klub
                            <select id="club_id" name="club_id" defaultValue={oldInput.club_id}>
                                <option value="">Mandiri (tanpa klub)</option>
                                {clubs.map((club) => <option value={String(club.id)} key={club.id}>{club.name}</option>)}
                            </select>
                            <small className="field-hint">Belum punya klub? Pilih &quot;Mandiri&quot; dulu, lalu pindahkan ke klub nanti.</small>
                            {renderFieldError('club_id')}
                        </label>

                        <button className="account-submit" type="submit">Simpan peserta</button>
                    </form>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default DirectoryAthletePage;
