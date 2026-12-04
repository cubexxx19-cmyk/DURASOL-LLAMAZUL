# Guía: subir a GitHub y publicar en Render

## 1. Descomprimir

Descomprime `durasol-glp.zip`. Aparece una carpeta `durasol-glp`. **No subas el zip a GitHub**: sube el contenido de esa carpeta.

## 2. Subir al GitHub de tu amigo

Tu amigo debe agregarte como colaborador: en el repositorio, **Settings → Collaborators → Add people**, con tu usuario de GitHub. Si no, que lo suba él mismo.

### Opción A: desde la página de GitHub (sin instalar nada)

1. Abre el repositorio y entra a **Add file → Upload files**.
2. Abre la carpeta `durasol-glp` y arrastra **todo lo que hay dentro** (carpetas y archivos) a la página.
   - En Mac, presiona `Cmd + Shift + .` en Finder para ver los archivos ocultos (`.gitignore`, `.dockerignore`, `.env.example`…) y arrástralos también.
3. Escribe un mensaje, por ejemplo `Sistema DURASOL en Laravel`, y pulsa **Commit changes**.
4. Revisa que en la raíz del repositorio se vean `Dockerfile`, `render.yaml`, `composer.json`, `app/`, `public/`, `resources/`…

### Opción B: con Git (recomendado)

Instala Git (https://git-scm.com) y abre una terminal dentro de la carpeta `durasol-glp`:

```bash
git init
git add .
git commit -m "Sistema DURASOL en Laravel"
git branch -M main
git remote add origin https://github.com/USUARIO_DE_TU_AMIGO/NOMBRE_DEL_REPO.git
git push -u origin main
```

- Si el repositorio ya tenía archivos (por ejemplo un README), antes del `push` ejecuta `git pull origin main --allow-unrelated-histories` y luego vuelve a hacer `git push -u origin main`.
- Cuando pida contraseña, GitHub no acepta tu clave normal. Usa un **token**: GitHub → Settings → Developer settings → Personal access tokens → *Generate new token*, con permiso `repo`.

## 3. Publicar en Render

1. Entra a https://render.com con la cuenta de GitHub que tiene acceso al repositorio.
2. Pulsa **New → Blueprint** y elige el repositorio. Render detecta `render.yaml`.
3. Render pide dos datos. Complétalos:
   - `ADMIN_EMAIL`: el correo con el que vas a ingresar.
   - `ADMIN_PASSWORD`: una contraseña segura.
4. Pulsa **Apply**. Render crea:
   - la base de datos PostgreSQL `durasol-glp-db`;
   - el servicio web `durasol-glp`. La primera construcción tarda de 5 a 10 minutos.
5. Cuando el servicio diga **Live**, abre su dirección (algo como `https://durasol-glp.onrender.com`) e ingresa con el correo y la contraseña del paso 3.

Cada vez que se suba un cambio a GitHub, Render vuelve a publicar solo.

### Cambiar la contraseña o el correo del administrador

El plan gratuito de Render no tiene consola. Cambia `ADMIN_EMAIL` / `ADMIN_PASSWORD` en la pestaña **Environment** del servicio y pulsa **Save, rebuild and deploy**. Al iniciar se actualiza la clave de ese usuario, o se crea si no existe. Con un plan pagado también puedes crear más usuarios desde la pestaña **Shell**: `php artisan glp:usuario "Nombre" correo@x.com clave`.

## ⚠️ Importante sobre el plan gratuito de Render

- **La base de datos gratuita vence a los 30 días.** Después hay 14 días para pasar a un plan pagado; si no, Render la borra con todos los datos. Para uso real, pasa la base de datos a un plan pagado. Mientras tanto, descarga respaldos frecuentes desde el módulo **Respaldo**.
- **El servicio gratuito se apaga tras 15 minutos sin visitas.** La siguiente visita tarda alrededor de un minuto en abrir. Los datos no se pierden.
- Solo se permite **una base de datos gratuita por cuenta**. Si tu amigo ya tiene una, el Blueprint fallará: borra la anterior o usa un plan pagado.
