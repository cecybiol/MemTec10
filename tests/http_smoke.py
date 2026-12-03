#!/usr/bin/env python3
"""Prueba de integración contra una instalación DE PRUEBAS. Crea registros QA; no borra datos."""
import os, re, sys, secrets, urllib.request, urllib.parse, urllib.error, http.cookiejar
BASE=(sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8080').rstrip('/')+'/index.php'
class Client:
 def __init__(self): self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def request(self, path='', data=None):
  try:
   r=self.opener.open(BASE+path, None if data is None else urllib.parse.urlencode(data).encode(), timeout=15)
   return r.status,r.read().decode('utf-8-sig'),r.url
  except urllib.error.HTTPError as ex:return ex.code,ex.read().decode(),ex.url
 def get(self,path=''):
  status,text,url=self.request(path);assert status==200,(status,path,text[:200]);return text,url
 def post(self,path,data):
  text,_=self.get(path);match=re.search(r'name="csrf" value="([^"]+)"',text);assert match,'CSRF ausente'
  return self.request(path,dict(data,csrf=match[1]))
 def login(self,name,password):
  s,t,u=self.post('',{'action':'login','username':name,'password':password});assert s==200 and 'Panel general' in t,(s,t[:200])
def ok(label):print('OK:',label)
admin=Client();status,text,_=admin.request('?page=equipment');assert status==200 and 'Iniciar sesión' in text;ok('anónimo no accede al inventario')
admin.login(os.environ.get('TEST_ADMIN_USER','qa_admin'),os.environ['TEST_ADMIN_PASSWORD']);ok('inicio de sesión')
for page in ['rooms','dashboard','equipment','components','software','interfaces','diagnostics','maintenance','guides','downloads','reports','users','audit','account']:
 t,_=admin.get('?page='+page);assert 'Fatal error' not in t and 'Warning:' not in t,page
ok('todas las secciones responden sin errores PHP')
status,_,_=admin.request('',{'action':'save','entity':'equipment'});assert status==403;ok('se rechaza escritura sin CSRF')
tag=secrets.token_hex(4);code='QA-'+tag
s,t,u=admin.post('?page=rooms&edit=0',{'action':'save','entity':'rooms','id':'0','name':'Sala QA '+tag,'description':'Prueba de sala','responsible':'QA'})
assert 'Registro guardado' in t
t,_=admin.get('?page=equipment&edit=0')
room=re.search(r'<option value="(\d+)"[^>]*>Sala QA '+tag+r'</option>',t)[1]
base={'action':'save','entity':'equipment','id':'0','version':'1','code':code,'type':'Notebook','brand':'Prueba','model':'QA','serial':'SER-'+tag,'room_id':room,'responsible':'QA','status':'Operativo','notes':'<script>alert(1)</script>','acquired_on':'','warranty_until':''}
s,t,u=admin.post('?page=equipment&edit=0',base);assert s==200 and 'Registro guardado' in t,(s,t[:300]);eq=re.search(r'view=(\d+)',u)[1]
assert '&lt;script&gt;' in t and '<script>alert(1)</script>' not in t;ok('equipo persistido y texto escapado frente a XSS')
s,t,u=admin.post('?page=equipment&edit=0',base);assert s==200 and 'Ya existe' in t;ok('código o serie duplicados rechazados')
for entity,data in [
 ('components',{'category':'Memoria RAM','description':'8 GB DDR4','serial':'','installed_on':'2026-01-01','removed_on':'','notes':'QA'}),
 ('software',{'name':'Lubuntu QA','version':'24.04','category':'Sistema operativo','license':'Libre','installed_on':'','notes':'QA'}),
 ('interfaces',{'name':'Ethernet','mac':'02:00:'+':'.join(tag[i:i+2] for i in range(0,8,2)),'ip':'192.0.2.15','allocation':'Estática','mask':'255.255.255.0','gateway':'192.0.2.1','dns':'192.0.2.1','hostname':'qa-'+tag,'vlan':'QA','switch_port':'QA','notes':''}),
 ('diagnostics',{'program_name':'Herramienta QA','area':'Mixto','test_type':'Diagnóstico','measured_result':'Resultado QA','test_outcome':'Pendiente','diagnosed_on':'2026-01-01','symptom':'Síntoma QA','tests':'Prueba QA','conclusion':'Conclusión QA','priority':'Alta','status':'Abierto','resolution':''}),
 ('maintenance',{'stage':'Realizado','scheduled_on':'','action_type':'Limpieza','performed_on':'2026-01-01','scope':'Hardware','kind':'Preventivo','description':'Limpieza QA','result':'Pruebas correctas','parts':'','cost':'1200.50','next_due':'2026-02-01'})]:
 s,t,u=admin.post('?page='+entity+'&edit=0&equipment='+eq,dict(data,action='save',entity=entity,id='0',equipment_id=eq));assert s==200 and 'Registro guardado' in t,(entity,s,t[:300])
ok('hardware, software, red, diagnóstico y mantenimiento persistidos')
t,_=admin.get('?page=equipment&view='+eq);assert all(x in t for x in ['8 GB DDR4','Lubuntu QA','192.0.2.15','Síntoma QA','Limpieza QA'])
diag=re.search(r'name="action" value="close"><input type="hidden" name="id" value="(\d+)"',t)[1]
maint=re.search(r'name="action" value="cancel"><input type="hidden" name="id" value="(\d+)"',t)[1]
s,t,u=admin.post('?page=equipment&view='+eq,{'action':'close','id':diag,'resolution':'Reemplazo y prueba de arranque QA'});assert 'Diagnóstico resuelto' in t
s,t,u=admin.post('?page=equipment&view='+eq,{'action':'cancel','id':maint,'reason':'Registro QA anulado'});assert 'Mantenimiento anulado' in t and 'Registro QA anulado' in t and 'Limpieza QA' in t
ok('cierre y anulación conservan historial')
updated=dict(base,id=eq,version='1',room_id=room)
s,t,u=admin.post('?page=equipment&edit='+eq,updated);assert 'Registro guardado' in t
s,t,u=admin.post('?page=equipment&edit='+eq,updated);assert 'Otro usuario modificó' in t;ok('edición simultánea no sobrescribe ficha')
# Una segunda sala permite verificar el traslado con todo su historial.
s,t,u=admin.post('?page=rooms&edit=0',{'action':'save','entity':'rooms','id':'0','name':'Destino '+tag,'description':'','responsible':''})
t,_=admin.get('?page=equipment&edit=0')
dest=re.search(r'<option value="(\d+)"[^>]*>Destino '+tag+r'</option>',t)[1]
s,t,u=admin.post('?page=equipment&edit='+eq,dict(base,id=eq,version='2',room_id=dest,type='Proyector'))
assert 'Registro guardado' in t and 'Destino '+tag in t and 'Limpieza QA' in t
t,_=admin.get('?page=equipment&room='+dest+'&type=Proyector')
assert code in t
t,_=admin.get('?page=equipment&room='+room)
assert code not in t
s,t,u=admin.post('?page=rooms&edit='+dest,{'action':'save','entity':'rooms','id':dest,'name':'Destino renombrado '+tag,'description':'','responsible':''})
t,_=admin.get('?page=equipment&view='+eq)
assert 'Destino renombrado '+tag in t
s,t,u=admin.post('?page=equipment&edit='+eq,dict(base,id=eq,version='4',room_id='999999'))
assert 'Seleccioná una sala' in t
ok('traslado conserva historial, filtros por sala/tipo, cambio de nombre y rechazo de sala inexistente')
password=secrets.token_urlsafe(20)
for role in ['tecnico','consulta']:
 name='qa_'+role+'_'+tag
 s,t,u=admin.post('?page=users&edit=0',{'action':'save','entity':'users','id':'0','name':name,'username':name,'role':role,'active':'1','password':password});assert 'Registro guardado' in t
 client=Client();client.login(name,password)
 for path in ['?page=users','?page=audit']:
  status,_,_=client.request(path);assert status==403,(role,path,status)
 s,t,u=client.post('?page=equipment',dict(base,code='QA-'+role+'-'+tag,serial='',id='0'))
 assert (s==403 if role=='consulta' else s==200 and 'Registro guardado' in t),(role,s)
 s,_,_=client.post('?page=guides',{'action':'save','entity':'guides','id':'0','title':'No autorizado','category':'Sistema','body':'QA'});assert s==403
ok('permisos de técnico y consulta aplicados en servidor')
s,t,u=admin.post('?page=downloads&edit=0',{'action':'save','entity':'downloads','id':'0','name':'QA','version':'','os':'Linux','category':'Diagnóstico','relative_path':'../secreto','license':'','sha256':'','description':''});assert 'Usá una ruta relativa' in t;ok('rechazo de rutas fuera del catálogo NAS')
s,t,u=admin.request('?page=reports&csv=1');assert s==200 and code in t and 'Código;Tipo' in t;ok('exportación CSV')
s,t,u=admin.post('?page=account',{'action':'logout'});assert 'Iniciar sesión' in t;ok('cierre de sesión')
print('Prueba completada. Los registros QA permanecen en la base de pruebas.')
