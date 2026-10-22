"""Sube una carpeta al FTP del Club por UNA sola conexión (curl abre una por archivo:
con ~11 000 archivos eso son horas).

Credenciales en FTP_USER / FTP_PASS (las carga scripts/lib-credenciales.sh del repo
promesas-infra; nunca se imprimen).

Uso:  python subir.py <carpeta-local> <carpeta-remota> [--no-pisar] [--chmod600 ruta/rel ...]
      --no-pisar   no sube un archivo que ya exista en el servidor (para no tocar
                   la base ni el .env en un redespliegue).
      --reanudar   salta los que ya están con el MISMO tamaño (una subida cortada:
                   el último archivo puede haber quedado a medias y se repite).

OJO en Git Bash: una ruta remota que empiece por «/» se convierte en
«C:/Program Files/Git/...». Pasarla sin la barra inicial (talento-app) o con
MSYS_NO_PATHCONV=1.
"""
import ftplib
import os
import sys
import time
from pathlib import Path

HOST = "ftp.clubpromesas.com"


def conectar():
    usuario, clave = os.environ["FTP_USER"], os.environ["FTP_PASS"]
    try:
        ftp = ftplib.FTP_TLS(HOST, timeout=60)
        ftp.login(usuario, clave)
        ftp.prot_p()
        cifrado = "TLS"
    except (ftplib.error_perm, OSError):
        ftp = ftplib.FTP(HOST, timeout=60)
        ftp.login(usuario, clave)
        cifrado = "sin TLS"
    ftp.set_pasv(True)
    print(f"conectado ({cifrado})", flush=True)
    return ftp


def existe_dir(ftp, ruta):
    try:
        ftp.cwd(ruta)
        return True
    except ftplib.error_perm:
        return False


def asegurar_dir(ftp, ruta, hechos):
    actual = ""
    for p in [p for p in ruta.split("/") if p]:
        actual += "/" + p
        if actual in hechos:
            continue
        if not existe_dir(ftp, actual):
            ftp.mkd(actual)
        hechos.add(actual)


def tamanos(ftp, carpeta, cache):
    """Tamaño de cada archivo de una carpeta remota, con UNA petición (MLSD) por
    carpeta: preguntar archivo por archivo hacía la reanudación de 11 000 archivos
    más lenta que subirlos."""
    if carpeta not in cache:
        try:
            cache[carpeta] = {n: int(f.get("size", -1)) for n, f in ftp.mlsd(carpeta, facts=["size", "type"])
                              if f.get("type") == "file"}
        except ftplib.error_perm:
            cache[carpeta] = {}
    return cache[carpeta]


def main():
    args = sys.argv[1:]
    no_pisar = "--no-pisar" in args
    reanudar = "--reanudar" in args
    args = [a for a in args if a not in ("--no-pisar", "--reanudar")]
    chmod = []
    if "--chmod600" in args:
        i = args.index("--chmod600")
        chmod, args = args[i + 1:], args[:i]
    local, remoto = Path(args[0]), "/" + args[1].strip("/")

    archivos = sorted(p for p in local.rglob("*") if p.is_file())
    ftp, hechos, cache = conectar(), set(), {}
    t0, subidos, saltados = time.time(), 0, 0
    for n, p in enumerate(archivos, 1):
        rel = p.relative_to(local).as_posix()
        destino = f"{remoto}/{rel}"
        for intento in range(3):
            try:
                carpeta, nombre = destino.rsplit("/", 1)
                if no_pisar or reanudar:
                    tam = tamanos(ftp, carpeta, cache).get(nombre)
                    if tam is not None and (no_pisar or tam == p.stat().st_size):
                        saltados += 1
                        break
                asegurar_dir(ftp, carpeta, hechos)
                with p.open("rb") as f:
                    ftp.storbinary(f"STOR {destino}", f)
                subidos += 1
                break
            except (ftplib.error_temp, OSError, EOFError):
                if intento == 2:
                    raise
                time.sleep(3)
                ftp, hechos = conectar(), set()
        if n % 500 == 0:
            print(f"  {n}/{len(archivos)} ({time.time() - t0:.0f} s)", flush=True)

    for rel in chmod:
        ftp.sendcmd(f"SITE CHMOD 600 {remoto}/{rel}")
    ftp.quit()
    print(f"listo: {subidos} subidos, {saltados} ya estaban, {time.time() - t0:.0f} s", flush=True)


if __name__ == "__main__":
    main()
