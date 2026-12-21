; Installer resmi "Anjungan Pendaftaran Mandiri JEC" (Inno Setup).
; Dibangun dari paket\JEC-Kiosk-Paket (hasil buat-paket.ps1 -DenganPhp), yang sudah berisi PHP portabel,
; sehingga pengguna hanya Next - Next - Finish tanpa diminta mengunduh apa pun.
;
; Cara membangun (di komputer pengelola):
;   1. powershell -ExecutionPolicy Bypass -File .\buat-paket.ps1 -DenganPhp
;   2. "C:\Program Files (x86)\Inno Setup 6\ISCC.exe" JEC-Kiosk.iss
; Hasil: paket\JEC-Kiosk-Installer-<versi>.exe
;
; Yang dilakukan installer di komputer anjungan:
;   - Menyalin semua berkas (web, vendor, PHP portabel, program verifikasi) ke folder tujuan.
;   - Menanyakan akun BPJS (boleh dikosongkan, diisi belakangan di config.json).
;   - Menjalankan PASANG.ps1 secara diam-diam: siapkan .env/database, pasang tugas terjadwal "JEC Biometrik"
;     dan "JEC Web Anjungan", isi config.json.
;   - Membuat ikon desktop dan Start Menu, dengan pilihan nyala otomatis saat Windows start.

#define MyAppName "Anjungan Pendaftaran Mandiri JEC"
#define MyAppVersion "1.7.1"
#define MyAppPublisher "JEC Eye Hospital and Clinics"
#define StageDir "paket\JEC-Kiosk-Paket"

[Setup]
AppId={{D4BFEF38-A93A-4C51-9CAA-843044BE64C8}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppSupportURL=https://github.com/bijep-hub/jec-kiosk-pasang
DefaultDirName=C:\JEC-Kiosk
DefaultGroupName=Anjungan JEC
DisableProgramGroupPage=yes
DisableReadyPage=no
PrivilegesRequired=admin
ArchitecturesInstallIn64BitMode=x64compatible
OutputDir=paket
OutputBaseFilename=JEC-Kiosk-Installer-{#MyAppVersion}
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
DisableWelcomePage=no
ChangesEnvironment=no

[Files]
Source: "{#StageDir}\*"; DestDir: "{app}"; Flags: recursesubdirs ignoreversion

[Tasks]
Name: "autostart"; Description: "Nyalakan anjungan otomatis (layar penuh) setiap komputer dihidupkan"; GroupDescription: "Pilihan tambahan:"; Flags: checkedonce

[Icons]
Name: "{autodesktop}\Anjungan JEC (layar penuh)"; Filename: "{app}\MULAI-ANJUNGAN-LAYAR-PENUH.bat"; WorkingDir: "{app}"
Name: "{autodesktop}\Matikan server Anjungan JEC"; Filename: "{app}\BERHENTI-ANJUNGAN.bat"; WorkingDir: "{app}"
Name: "{group}\Anjungan JEC (layar penuh)"; Filename: "{app}\MULAI-ANJUNGAN-LAYAR-PENUH.bat"; WorkingDir: "{app}"
Name: "{group}\Anjungan JEC (jendela biasa)"; Filename: "{app}\MULAI-ANJUNGAN.bat"; WorkingDir: "{app}"
Name: "{group}\Matikan server Anjungan JEC"; Filename: "{app}\BERHENTI-ANJUNGAN.bat"; WorkingDir: "{app}"
Name: "{group}\Panduan"; Filename: "{app}\docs\PANDUAN.md"
Name: "{group}\Uninstall {#MyAppName}"; Filename: "{uninstallexe}"
Name: "{commonstartup}\Anjungan JEC"; Filename: "{app}\MULAI-ANJUNGAN-LAYAR-PENUH.bat"; WorkingDir: "{app}"; Tasks: autostart

[Run]
Filename: "powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\PASANG.ps1"" -Folder ""{app}"" -TanpaPertanyaan -TanpaIkon -KredFile ""{app}\_kred.json"""; StatusMsg: "Menyiapkan web, database, dan program verifikasi (sekitar 1 menit)..."; Flags: runhidden waituntilterminated
Filename: "{app}\MULAI-ANJUNGAN-LAYAR-PENUH.bat"; Description: "Nyalakan anjungan sekarang"; WorkingDir: "{app}"; Flags: postinstall nowait skipifsilent

[UninstallRun]
Filename: "powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\jec-biometrik\hapus-autostart.ps1"""; RunOnceId: "HapusTugasJec"; Flags: runhidden waituntilterminated

[Code]
var
  AkunPage: TInputQueryWizardPage;

procedure InitializeWizard;
begin
  AkunPage := CreateInputQueryPage(wpSelectDir,
    'Akun BPJS', 'Akun untuk login otomatis ke Frista dan aplikasi sidik jari',
    'Dipakai program verifikasi (JEC Biometrik) untuk masuk ke aplikasi BPJS secara otomatis.' + #13#10 +
    'Boleh dikosongkan dan diisi belakangan di config.json.');
  AkunPage.Add('Username BPJS:', False);
  AkunPage.Add('Password BPJS:', True);
end;

function JsonEsc(S: String): String;
begin
  StringChangeEx(S, '\', '\\', True);
  StringChangeEx(S, '"', '\"', True);
  Result := S;
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  KredPath: String;
  Isi: TArrayOfString;
begin
  if CurStep = ssPostInstall then
  begin
    if (AkunPage.Values[0] <> '') or (AkunPage.Values[1] <> '') then
    begin
      KredPath := ExpandConstant('{app}\_kred.json');
      SetArrayLength(Isi, 1);
      Isi[0] := '{"username":"' + JsonEsc(AkunPage.Values[0]) + '","password":"' + JsonEsc(AkunPage.Values[1]) + '"}';
      SaveStringsToFile(KredPath, Isi, False);
    end;
  end;
end;
