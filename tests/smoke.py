"""Pruebas HTTP sobre una instalación demo local. Crea y elimina sus propios registros.
Uso: python tests/smoke.py --cms http://localhost:8000 --laravel http://localhost:8001
Requiere la instalación --demo y las contraseñas iniciales. Usa una base de pruebas.
"""
import argparse
import html
import http.cookiejar
import json
import os
import re
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

args = argparse.ArgumentParser()
args.add_argument('--cms', default='http://localhost:8000')
args.add_argument('--laravel', default='http://localhost:8001')
args.add_argument('--html-output', default='')
options = args.parse_args()
checks = []

def check(condition, description):
    assert condition, description
    checks.append(description)
    print('OK', description, flush=True)

class Client:
    def __init__(self, base):
        self.base = base.rstrip('/')
        self.cookies = http.cookiejar.CookieJar()
        self.http = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(self.cookies))

    def call(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            response = self.http.open(self.base + path, body)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read().decode(), response.geturl()

    def token(self, path, laravel=False):
        status, body, _ = self.call(path)
        assert status == 200, (status, body[:100])
        name = '_token' if laravel else 'csrf'
        match = re.search(r'name="' + name + r'"[^>]*value="([^"]+)"', body)
        assert match, (path, body[:100])
        return html.unescape(match.group(1))

    def login(self, role='admin', laravel=False, password=None):
        path = '/login' if laravel else '/index.php?r=login'
        token = self.token(path, laravel)
        return self.call(path, {('_token' if laravel else 'csrf'): token, 'email': role + '@inmobiliaria.test', 'password': password or ('AdminCMS2026!' if role == 'admin' else 'EditorCMS2026!')})

    def post(self, route, data):
        token = self.token('/index.php?r=admin')
        return self.call('/index.php?r=' + route, dict(data, csrf=token))

public = Client(options.cms)
admin = Client(options.cms)
editor = Client(options.cms)
la = Client(options.laravel)
le = Client(options.laravel)

code, body, location = public.call('/index.php?r=admin')
check(code == 200 and 'r=login' in location, 'Panel PHP anónimo redirige al login')
code, body, _ = public.call('/index.php?r=login', {'email':'admin@inmobiliaria.test','password':'AdminCMS2026!'})
check(code == 419, 'Login PHP rechaza POST sin CSRF')
code, body, _ = public.call('/index.php?r=api/properties')
page1 = json.loads(body)
check(code == 200 and len(page1['items']) == 5 and page1['total'] >= 10, 'API real con cinco publicaciones por página y al menos diez datos')
page2 = json.loads(public.call('/index.php?r=api/properties&page=2')[1])
check(not ({p['id'] for p in page1['items']} & {p['id'] for p in page2['items']}), 'Paginación sin repetir elementos')
query = urllib.parse.quote("' OR 1=1 --")
check(json.loads(public.call('/index.php?r=api/properties&q='+query)[1])['total'] == 0, 'Filtro con intento SQL permanece parametrizado')
check('r=admin' in admin.login()[2], 'Login administrador PHP')
check('r=admin' in editor.login('editor')[2], 'Login editor PHP')
check(editor.call('/index.php?r=categories')[0] == 403, 'Editor no administra categorías PHP')
check(admin.call('/index.php?r=delete&id=1')[0] == 405, 'Borrado por GET rechazado')
check(admin.call('/index.php?r=delete', {'id':1})[0] == 419, 'Borrado sin token rechazado')

payload = {'category_id':page1['items'][0]['category_id'], 'title':'Prueba CMS automatizada', 'description':'Descripción de prueba suficientemente extensa para validar el formulario del proyecto.', 'city':'Nagua', 'address':'Calle de prueba número 1', 'price':'25000', 'currency':'DOP', 'bedrooms':'2', 'bathrooms':'1', 'area':'90', 'status':'published'}
check(admin.post('edit', dict(payload, title='x'))[0] == 422, 'Servidor repite validación de formulario')
check('r=admin' in admin.post('edit', payload)[2], 'Administrador crea publicación')
item = json.loads(public.call('/index.php?r=api/properties&q=Prueba%20CMS%20automatizada')[1])['items'][0]
item_id = item['id']
check(editor.call('/index.php?r=edit&id='+str(item_id))[0] == 403, 'Editor no edita contenido de otro autor')
check(editor.post('delete', {'id':item_id})[0] == 403, 'Editor no borra contenido de otro autor')
check(admin.post('edit', dict(payload,id=item_id,price='26000'))[0] == 200, 'Administrador actualiza publicación')
check('26,000.00' in public.call('/index.php?r=detail&id='+str(item_id))[1], 'Lectura confirma cambios persistidos')
xss='<script>alert(1)</script> prueba CMS'
check(editor.post('edit',dict(payload,title=xss))[0] == 200, 'Editor guarda publicación como borrador')
editor_panel=editor.call('/index.php?r=admin')[1]
match=re.search(r'id=(\d+)">' + re.escape(html.escape(xss, quote=True)), editor_panel)
assert match, editor_panel[-1000:]
draft_id=int(match.group(1))
check(public.call('/index.php?r=detail&id='+str(draft_id))[2].endswith('r=login'), 'Borrador privado exige autenticación')
check(json.loads(public.call('/index.php?r=api/properties&q='+urllib.parse.quote(xss))[1])['total'] == 0, 'Editor no puede forzar publicación enviando published')
check('&lt;script&gt;' in editor.call('/index.php?r=detail&id='+str(draft_id))[1], 'XSS escapado en salida PHP')
check(editor.post('delete',{'id':draft_id})[0] == 200, 'Editor borra su propio borrador')
check(admin.post('delete',{'id':item_id})[0] == 200, 'Administrador elimina publicación de prueba')

code, body, location=la.call('/categories')
check(code==200 and location.endswith('/login'), 'Laravel anónimo redirige al login')
check(la.call('/login', {'email':'admin@inmobiliaria.test','password':'AdminCMS2026!'})[0]==419, 'Laravel rechaza login sin CSRF')
check(la.login(laravel=True)[2].endswith('/categories'), 'Laravel autentica el mismo hash bcrypt')
check(le.login('editor',laravel=True)[0]==403, 'Laravel deniega categorías al editor')
token=la.token('/categories', True)
name='Categoría de prueba CMS'
check(la.call('/categories', {'_token':token,'name':name})[0]==200, 'Laravel crea categoría con Eloquent')
category_html=la.call('/categories')[1]
assert name in category_html
match=re.search(r'/categories/(\d+)/edit[^>]*>Editar',category_html)
# Encuentra el ID de la categoría creada mediante su fila, sin depender del orden del listado.
row=re.search(r'<tr><td>'+re.escape(name)+r'</td>.*?</tr>',category_html,re.S).group(0)
category_id=re.search(r'/categories/(\d+)/edit',row).group(1)
new_name='<b>Prueba categoría CMS</b>'
check(la.call('/categories/'+category_id+'/update',{'_token':token,'name':new_name})[0]==200, 'Laravel actualiza categoría')
check('&lt;b&gt;Prueba categoría CMS&lt;/b&gt;' in la.call('/categories')[1], 'Blade escapa contenido de categorías')
check(html.escape(new_name) in admin.call('/index.php?r=categories')[1], 'PHP y Laravel comparten la categoría persistida')
check(la.call('/categories/'+category_id+'/delete',{'_token':token})[0]==200, 'Laravel elimina categoría vacía')
existing_id=str(page1['items'][0]['category_id'])
check('Reasigna' in la.call('/categories/'+existing_id+'/delete',{'_token':token})[1], 'Laravel conserva categoría referenciada por propiedades')
fk_response=admin.post('category-delete',{'id':existing_id})
check(fk_response[0]==200 and 'tiene publicaciones' in fk_response[1], 'PDO maneja FK de categoría en uso')
# Crea/actualiza/borra otra categoría por el módulo PDO.
created_name='Prueba PDO CMS'
code, body, _=admin.post('categories',{'name':created_name})
check(code==200 and created_name in body, 'PDO crea categoría')
row=re.search(r'<tr><td>'+created_name+r'</td>.*?</tr>',body,re.S).group(0)
cat_id=re.search(r'r=categories&amp;id=(\d+)',row).group(1)
check('Prueba PDO editada' in admin.post('categories',{'id':cat_id,'name':'Prueba PDO editada'})[1], 'PDO edita categoría')
check('Prueba PDO editada' not in admin.post('category-delete',{'id':cat_id})[1], 'PDO borra categoría vacía')

password_token=admin.token('/index.php?r=password')
check(admin.call('/index.php?r=password',{'csrf':password_token,'current_password':'AdminCMS2026!','new_password':'PruebaCambioCMS2026!','confirm_password':'PruebaCambioCMS2026!'})[0]==200, 'Cambio de contraseña con verificación y CSRF')
admin2=Client(options.cms)
check('r=admin' in admin2.login(password='PruebaCambioCMS2026!')[2], 'Nueva contraseña permite iniciar sesión')
password_token=admin2.token('/index.php?r=password')
admin2.call('/index.php?r=password',{'csrf':password_token,'current_password':'PruebaCambioCMS2026!','new_password':'AdminCMS2026!','confirm_password':'AdminCMS2026!'})

if options.html_output:
    output=Path(options.html_output); output.mkdir(parents=True,exist_ok=True)
    pages=[('inicio',public,'/'),('catalogo',public,'/index.php?r=catalog'),('detalle',public,'/index.php?r=detail&id=1'),('login',public,'/index.php?r=login'),('panel',admin2,'/index.php?r=admin'),('editor',admin2,'/index.php?r=edit'),('categorias',admin2,'/index.php?r=categories'),('password',admin2,'/index.php?r=password'),('laravel-categorias',la,'/categories'),('laravel-formulario',la,'/categories/create')]
    for name,client,path in pages: (output/(name+'.html')).write_text(client.call(path)[1])
    (output/'laravel-login.html').write_text(Client(options.laravel).call('/login')[1])

anon=Client(options.cms)
token=anon.token('/index.php?r=login')
for _ in range(6):
    code,_,_=anon.call('/index.php?r=login', {'csrf':token,'email':'no-existe@inmobiliaria.test','password':'IncorrectaCMS2026!'})
check(code==429,'Límite persistente tras intentos fallidos de login PHP')
check(admin2.post('logout',{})[2].endswith('r=home'),'Logout PHP por POST')
check('r=login' in admin2.call('/index.php?r=admin')[2],'Sesión cerrada pierde acceso al panel')
check(la.call('/logout',{'_token':token})[0]==419,'Logout Laravel rechaza token de otra sesión')
laravel_token=la.token('/categories',True)
check(la.call('/logout',{'_token':laravel_token})[2].endswith('/login'),'Logout Laravel válido termina sesión')
check(la.call('/categories')[2].endswith('/login'),'Laravel cerrado pierde acceso a categorías')
print(json.dumps({'checks_passed':len(checks),'checks':checks},ensure_ascii=False,indent=2))
