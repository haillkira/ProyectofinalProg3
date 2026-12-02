"""Regresión HTTP de fotografías contra una instalación demo local. Requiere Pillow.
Uso: python tests/photos.py --cms http://localhost:8000
Crea propiedades propias de prueba y las elimina al terminar. No usa fotos del usuario.
"""
import argparse
import concurrent.futures
import html
import http.cookiejar
import io
import json
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from PIL import Image

parser = argparse.ArgumentParser()
parser.add_argument('--cms', default='http://localhost:8000')
options = parser.parse_args()
checks = []

def check(condition, label):
    assert condition, label
    checks.append(label)
    print('OK', label, flush=True)

class Client:
    def __init__(self):
        self.http = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def call(self, path, data=None, headers=None):
        if isinstance(data, dict):
            data = urllib.parse.urlencode(data).encode()
        request = urllib.request.Request(options.cms + path, data=data, headers=headers or {})
        try:
            response = self.http.open(request, timeout=45)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read(), response.geturl(), response.headers

    def token(self, path='/index.php?r=admin'):
        code, body, _, _ = self.call(path)
        assert code == 200, body[:200]
        return re.search(rb'name="csrf" value="([^"]+)"', body).group(1).decode()

    def login(self, editor=False):
        return self.call('/index.php?r=login', {'csrf':self.token('/index.php?r=login'), 'email':('editor' if editor else 'admin')+'@inmobiliaria.test', 'password':'EditorCMS2026!' if editor else 'AdminCMS2026!'})

    def post(self, route, data):
        return self.call('/index.php?r='+route, dict(data, csrf=self.token()))

    def upload(self, property_id, files, token=None):
        boundary = 'cms'+secrets.token_hex(16)
        parts = []
        for name, value in {'id':str(property_id), 'csrf':token or self.token()}.items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode())
        for name, mime, content in files:
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="photos[]"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode()+content+b'\r\n')
        parts.append(f'--{boundary}--\r\n'.encode())
        return self.call('/index.php?r=photos&id='+str(property_id), b''.join(parts), {'Content-Type':'multipart/form-data; boundary='+boundary})

    def photos(self, property_id):
        body = self.call('/index.php?r=photos&id='+str(property_id))[1]
        return list(dict.fromkeys(int(value) for value in re.findall(rb'name="photo_id" value="(\d+)"', body)))

admin = Client()
editor = Client()
public = Client()
admin.login()
editor.login(True)
check('r=login' in public.call('/index.php?r=photos&id=1')[2], 'Gestor de fotos exige autenticación')
fixture_prefix = 'Fotos CMS ' + secrets.token_hex(4)
payload = {'category_id':'1', 'title':fixture_prefix, 'description':'Descripción de prueba del módulo de fotografías, suficientemente extensa para la validación.', 'city':'Nagua', 'address':'Calle de prueba fotográfica 100', 'price':'20000', 'currency':'DOP', 'bedrooms':'0', 'bathrooms':'0', 'area':'5000', 'status':'published'}
created = []

def create(client, title):
    response = client.post('edit', dict(payload,title=title))
    assert response[0] == 200
    row = re.search(rb'<tr><td><a[^>]+id=(\d+)[^>]*>'+title.encode()+rb'</a>',response[1])
    assert row, response[1][-500:]
    value = int(row.group(1))
    created.append(value)
    return value

def fixture(format, size, color):
    output = io.BytesIO()
    Image.new('RGB',size,color).save(output,format=format)
    return output.getvalue()

png = fixture('PNG',(400,250),'green')
jpeg = fixture('JPEG',(300,200),'blue')
valid_png = ('foto.png','image/png',png)
valid_jpeg = ('foto.jpg','image/jpeg',jpeg)

try:
    property_id = create(admin, fixture_prefix)
    other_id = create(admin, fixture_prefix+' otra')
    editor_id = create(editor, fixture_prefix+' editor')
    check(editor.call('/index.php?r=photos&id='+str(property_id))[0]==403, 'Editor no administra fotografías ajenas')
    check(editor.upload(property_id,[valid_png])[0]==403, 'Servidor rechaza carga sobre propiedad ajena')
    check(admin.upload(property_id,[valid_png,valid_jpeg])[0]==200, 'Carga JPEG y PNG en un solo lote')
    photo_ids = admin.photos(property_id)
    check(len(photo_ids)==2, 'Dos imágenes persistidas tras el lote válido')
    code, data, _, headers = public.call('/index.php?r=photo&id='+str(photo_ids[0]))
    check(code==200 and headers.get_content_type()=='image/jpeg' and Image.open(io.BytesIO(data)).format=='JPEG', 'Salida pública JPEG recodificada')
    check(admin.upload(property_id,[valid_png,('ataque.jpg','image/jpeg',b'<?php echo "test"; ?>')])[0]==422, 'Contenido falso rechazado aunque declare MIME JPEG')
    check(len(admin.photos(property_id))==2, 'Lote mixto inválido no agrega parcialmente la foto válida')
    check(admin.upload(property_id,[('vector.svg','image/svg+xml',b'<svg xmlns="http://www.w3.org/2000/svg"/>')])[0]==422, 'SVG rechazado')
    large = fixture('PNG',(4000,3300),'white')
    check(admin.upload(property_id,[('grande.png','image/png',large)])[0]==422, 'Imagen mayor de doce megapíxeles rechazada')
    check(admin.upload(property_id,[('peso.jpg','image/jpeg',jpeg+b' '*(5*1024*1024))])[0]==422, 'Archivo mayor de cinco MB rechazado')
    check(admin.upload(property_id,[valid_png]*9)[0]==422, 'Lote de nueve fotos rechazado')
    check(admin.call('/index.php?r=photos&id='+str(property_id), b' '*(44*1024*1024+1), {'Content-Type':'application/x-www-form-urlencoded'})[0]==413, 'Lote mayor que post_max_size devuelve 413')
    check(admin.upload(property_id,[valid_png],token='invalido')[0]==419, 'Carga con token CSRF inválido rechazada')
    check(admin.call('/index.php?r=photo-delete&id='+str(property_id))[0]==405, 'Borrado de imagen por GET rechazado')
    check(admin.call('/index.php?r=photo-delete',{'id':property_id,'photo_id':photo_ids[0]})[0]==419, 'Borrado de imagen sin token rechazado')
    admin.post('photo-cover',{'id':property_id,'photo_id':photo_ids[1]})
    items = json.loads(public.call('/index.php?r=api/properties&q='+urllib.parse.quote(fixture_prefix))[1])['items']
    item = next(item for item in items if item['id']==property_id)
    check(item['cover_id']==photo_ids[1] and item['photo_count']==2, 'API expone la portada elegida y el conteo de fotos')
    check(admin.photos(property_id)[0]==photo_ids[1], 'Galería y gestor muestran la portada primero')
    admin.post('photo-delete',{'id':other_id,'photo_id':photo_ids[0]})
    check(len(admin.photos(property_id))==2, 'ID de foto de otra propiedad no permite borrarla')
    admin.post('edit',dict(payload,id=property_id,status='draft'))
    check(public.call('/index.php?r=photo&id='+str(photo_ids[0]))[0]==404, 'Fotos de borrador ocultas al visitante')
    check(editor.call('/index.php?r=photo&id='+str(photo_ids[0]))[0]==404, 'Fotos privadas ocultas a otro editor')
    check(admin.call('/index.php?r=photo&id='+str(photo_ids[0]))[0]==200, 'Administrador ve fotos de borrador')
    admin.post('edit',dict(payload,id=property_id,status='published'))
    check(public.call('/index.php?r=photo&id='+str(photo_ids[0]))[0]==200, 'Publicar vuelve accesibles las fotos')
    admin.post('photo-delete',{'id':property_id,'photo_id':photo_ids[1]})
    check(public.call('/index.php?r=photo&id='+str(photo_ids[1]))[0]==404 and admin.photos(property_id)==[photo_ids[0]], 'Borrar portada conserva y promueve la foto restante')
    oriented = io.BytesIO()
    source = Image.new('RGB',(3000,1000),'orange')
    exif = Image.Exif(); exif[274]=6
    source.save(oriented,format='JPEG',exif=exif)
    check(admin.upload(property_id,[('orientada.jpg','image/jpeg',oriented.getvalue())])[0]==200, 'JPEG con orientación EXIF aceptado')
    oriented_id = admin.photos(property_id)[-1]
    stored = Image.open(io.BytesIO(public.call('/index.php?r=photo&id='+str(oriented_id))[1]))
    check(stored.size==(533,1600) and 274 not in stored.getexif(), 'Orientación corregida, lado mayor 1600px y metadatos retirados')
    check(editor.upload(editor_id,[valid_png]*6)[0]==200, 'Autor carga seis fotos en su propio borrador')
    admin_token=admin.token(); editor_token=editor.token()
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        futures=[pool.submit(admin.upload,editor_id,[valid_png]*2,admin_token),pool.submit(editor.upload,editor_id,[valid_jpeg]*2,editor_token)]
        statuses=sorted(future.result()[0] for future in futures)
    check(statuses==[200,422] and len(admin.photos(editor_id))==8, 'Cargas simultáneas respetan el máximo de ocho')
    remaining_ids=admin.photos(property_id)
    admin.post('delete',{'id':property_id}); created.remove(property_id)
    check(all(public.call('/index.php?r=photo&id='+str(value))[0]==404 for value in remaining_ids), 'Borrar propiedad elimina sus referencias de imágenes')
finally:
    for property_id in created:
        admin.post('delete',{'id':property_id})

print(json.dumps({'checks_passed':len(checks),'checks':checks},ensure_ascii=False,indent=2))
