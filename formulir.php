<?php
$judul_halaman = "Perpustakaan Al-Kautsar MAN 2 Rembang";
include "layout/header.php";
?>
  <main class="form-page">
    <section class="form-card">
        <h2>Formulir Pendaftaran Anggota Baru</h2>
        <p class="form-intro">Isi data berikut dengan benar untuk mendaftar sebagai anggota Perpustakan Al-Kautsar MAN 2 Rembang. Kolom bertanda <span class="required" aria-hidden="true">*</span>wajib diisi</p>
        <form action="prosespendaftaran.php" method="POST">

            <fieldset>
                <legend>Data Diri</legend>
                <div class="form-group">
                    <label for="nama">Nama Lengkap <span class="required" aria-hidden="true">*</span></label>
                    <input type="text" id="nama" name="nama" placeholder="Contoh: Siti Aisyah" required minlength="3" maxlength="60" pattern="[A-Za-z . ',]+" title="Gunakan huruf saja (boleh spasi, titik, koma), minimal 3 karakter." autocomplete="name">
                    <small class="hint">Hanya huruf, minimal 3 karakter.</small>
                </div>
                <div class="form-group">
                  <label for="nomor-induk">NIS / NIP <span class="required" aria-hidden="true">*</span></label>
                  <input type="text" id="nomor-induk" name="nomor_induk" placeholder="Contoh: 2509117258" required inputmode="numeric" pattern="[0-9]{8,18}" title="Isi 8 digit angka." maxlength="18">
                  <small class="hint">Siswa isi NIS, guru dan tenaga kependidikan isi NIP. Angka saja, 8&ndash;18 digit.</small>
                </div>

<div class="form-group">
    <label for="password">
        password <span class="required" aria-hidden="true">*</span>
    </label>
    <input
        type="password"
        id="password"
        name="password"
        placeholder="Buat kata sandi"
        required
        minlength="8"
        autocomplete="new-password"
    >
    <small class="hint">
        Minimal 8 karakter. Gunakan kata sandi yang mudah diingat tetapi sulit ditebak.
    </small>
</div>

<div class="form-group">
    <label for="konfirmasi_password">
        Konfirmasi Kata Sandi <span class="required" aria-hidden="true">*</span>
    </label>
    <input
        type="password"
        id="konfirmasi_password"
        name="konfirmasi_password"
        placeholder="Masukkan kembali kata sandi"
        required
        minlength="8"
        autocomplete="new-password"
    >
    <small class="hint">
        Masukkan kembali kata sandi yang sama.
    </small>
</div>


                <div class="form-group">
                  <label for="email">Email <span class="required" aria-hidden="true">*</span></label>
                  <input type="email" id="email" name="email" placeholder="nama@contoh.com" required pattern="[^\s@]+@[^\s@]+\.[A-Za-z]{2,}" title="Format email: nama@domain.com" autocomplete="email">
                  <small class="hint">Format: nama@domain.com</small>
                </div>

                <div class="form-group">
                  <label for="telepon">Nomor HP</label>
                  <input type="tel" id="telepon" name="telepon" placeholder="Contoh: 081234567890" pattern="08[0-9]{8,11}" title="Mulai dengan 08, diikuti 8-11 angka (tanpa spasi atau tanda hubung)." autocomplete="tel">
                  <small class="hint">Opsional. Diawali 08, 10&ndash;13 digit.</small>
                </div>

                <div class="form-group">
                  <label for="tgl-lahir">Tanggal lahir <span class="required" aria-hidden="true">*</span></label>
                  <input type="date" id="tgl-lahir" name="tgl_lahir" required min="1960-01-01" max="2012-12-31" autocomplete="bday">
                  <small class="hint">Pilih tanggal dari kalender (1960&ndash;2012).</small>
                </div>

                <div class="form-group">
                  <span class="group-label" id="lbl-jk">Jenis kelamin <span class="required" aria-hidden="true">*</span></span>
                  <div class="option-group cards" role="radiogroup" aria-labelledby="lbl-jk">
                    <label><input type="radio" name="jenis_kelamin" value="L" required><span class="opt-text"><span class="opt-title">Laki-laki</span></span></label>
                      <label><input type="radio" name="jenis_kelamin" value="P" required><span class="opt-text"><span class="opt-title">perempuan</span></span></label>
                  </div>
                </div>

                <div class="form-group">
                  <label for="alamat">Alamat</label>
                  <textarea id="alamat" name="alamat" rows="3" maxlength="200" placeholder="Alamat tempat tinggal (opsional)"></textarea>
                  <small class="hint">Opsional, maksimal 200 karakter.</small>
                </div>
            </fieldset>

            <fieldset>
              <legend>Keanggotaan</legend>
              <div class="form-group">
                <label for="Kelas-unit">Kelas / unit <span class="required" aria-hidden="true">*</span></label>
                <select id="Kelas-unit" name="Kelas_unit" required>
                  <option value="" selected disabled>--Pilih kelas atau unit --</option>
                  <optgroup label="Kelas X">
                    <option value="X-MIPA">X MIPA</option>
                    <option value="X-IPS">X IPS</option>
                    <option value="X-Keagamaan">X Keagamaan</option>
                    <option value="X-Bahasa">X Bahasa</option>
                  </optgroup>
                  <optgroup label="Kelas XI">
                    <option value="XI-MIPA">XI-MIPA</option>
                    <option value="XI-IPS">XI IPS</option>
                    <option value="XI-Keagamaan">XI Keagamaan</option>
                    <option value="XI-Bahasa">XI Bahasa</option>
                  </optgroup>
                  <optgroup label="Kelas XII">
                    <option value="XII-MIPA">XII MIPA</option>
                    <option value="XII-IPS">XII IPS</option>
                    <option value="XII-Keagamaan">XII Keagamaan</option>
                    <option value="XII-Bahasa">XII Bahasa</option>
                  </optgroup>
                  <optgroup label="Guru dan tenaga Kependidikan">
                    <option value="guru">Guru</option>
                    <option value="tendik">Tenaga Kependidikan (TU, Laboran, dll)</option>
                  </optgroup>
                </select>
                <small class="hint">Siswa pilih kelas. Guru dan tenaga kependidikan pilih unit.</small>
              </div>

              <div class="form-group">
                <span class="group-label" id="lbl-minat">Minat Koleksi</span>
                <div class="option-group cards" role="group" aria-labelledby="lbl-minat">
                  <label><input type="checkbox" name="minat[]" value="Pelajaran"><span class="opt-text"><span class="opt-title">Pelajaran</span></label>
                  <label><input type="checkbox" name="minat[]" value="Agama"><span class="opt-text"><span class="opt-title">Agama</span></label>
                   <label><input type="checkbox" name="minat[]" value="Sains"><span class="opt-text"><span class="opt-title">Sains</span></label>
                   <label><input type="checkbox" name="minat[]" value="Referensi"><span class="opt-text"><span class="opt-title">Referensi</span></label>
                  <label><input type="checkbox" name="minat[]" value="Lainnya"><span class="opt-text"><span class="opt-title">Lainnya</span></label>
                </div>
                <small class="hint">Boleh memilih lebih dari satu.</small>
              </div>
            </fieldset>

            <fieldset>
              <legend>Persetujuan</legend>
              <div class="form-group">
                <div class="option-group cards">
                  <label><input type="checkbox" name="setuju" value="ya" required>
                  <span class="opt-text"><span class="opt-title">Saya menyatakan data di atas benar dan bersedia memenuhi tata tertib perpustakaan Al-Kautsar.<span class="required" aria-hidden="true">*</span></label>
                </div>
              </div>
            </fieldset>

            <div class="form-actions">
              <button type="submit" class="btn-submit">Daftar Sekarang</button>
              <button type="reset" class="btn-reset">Atur Ulang</button>
            </div>
        </form>
    </section>
  </main>
  <?php include "layout/footer.php"; ?>