#!/usr/bin/env python3
"""Verifica filas únicas, columnas de pruebas y fichas por equipo. Solo en una BD de pruebas."""
import os,re,sys,secrets,urllib.request,urllib.parse,urllib.error,http.cookiejar
BASE=sys.argv[1].rstrip('/')+'/index.php'
op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(path='',data=None):
 r=op.open(BASE+path,None if data is None else urllib.parse.urlencode(data).encode(),timeout=15)
 t=r.read().decode();assert 'Fatal error' not in t and 'Warning:' not in t
 return t,r.url

def post(path,data):
 t,_=request(path);csrf=re.search(r'name="csrf" value="([^"]+)"',t)[1]
 return request(path,dict(data,csrf=csrf))

def row_for(t,eq):
 rows=re.findall(r'<tr class="equipment-summary" data-equipment-id="(\d+)">(.*?)</tr>',t,re.S)
 chosen=[row for id,row in rows if id==eq];assert len(chosen)==1,(eq,len(chosen))
 return chosen[0]

t,_=post('',{'action':'login','username':os.environ['TEST_ADMIN_USER'],'password':os.environ['TEST_ADMIN_PASSWORD']});assert 'Panel general' in t
tag=secrets.token_hex(4)
t,_=post('?page=rooms&edit=0',{'action':'save','entity':'rooms','id':'0','name':'Vistas '+tag,'description':'QA','responsible':'QA'})
t,_=request('?page=equipment&edit=0');room=re.search(r'<option value="(\d+)"[^>]*>Vistas '+tag+'</option>',t)[1]
equips=[]
for suffix in ['A','B']:
 t,u=post('?page=equipment&edit=0',{'action':'save','entity':'equipment','id':'0','version':'1','code':'VISTA-'+tag+'-'+suffix,'type':'Escritorio','brand':'Prueba','model':'Matriz','serial':'','room_id':room,'responsible':'QA','status':'Operativo','notes':'Texto avanzado original QA','acquired_on':'','warranty_until':''})
 assert 'Registro guardado' in t;equips.append(re.search(r'view=(\d+)',u)[1])
eq,empty=equips
for category,description,removed in [('CPU','CPU-MATRIZ',''),('Memoria RAM','RAM-MATRIZ',''),('Tarjetas de expansión','GPU-MATRIZ',''),('Memoria RAM','RAM-RETIRADA','2026-01-01')]:
 t,_=post('?page=components&edit=0&equipment='+eq,{'action':'save','entity':'components','id':'0','equipment_id':eq,'category':category,'description':description,'serial':'','installed_on':'','removed_on':removed,'notes':'Evidencia avanzada QA'});assert 'Registro guardado' in t

t,_=request('?page=components&room='+room);row=row_for(t,eq);row_for(t,empty)
assert all(label in t for label in ['CPU','Memoria RAM','Placa madre','Almacenamiento secundario','Tarjetas de expansión','Periféricos'])
assert all(value in row for value in ['CPU-MATRIZ','RAM-MATRIZ','GPU-MATRIZ']) and 'RAM-RETIRADA' not in row
assert t.count('class="equipment-summary"')==2

t,_=request('?page=equipment&view='+eq+'&section=components');assert 'RAM-RETIRADA' in t and 'Evidencia avanzada QA' in t
assert 'id="software"' not in t and 'id="diagnostics"' not in t
print('OK: HW una fila por equipo, columnas solicitadas, retirados solo en detalle y detalle centrado')

for program,date,result in [('memtest86','2026-02-02','RAM 0 errores reciente'),('MemTest86','2026-01-01','RAM 7 errores anterior'),('CrystalDiskInfo','2026-02-02','Disco Bueno 98%'),('lm-sensors','2026-02-02','CPU 51 °C'),('Herramienta <QA>','2026-02-02','Salida <script> QA')]:
 t,_=post('?page=diagnostics&edit=0&equipment='+eq,{'action':'save','entity':'diagnostics','id':'0','equipment_id':eq,'program_name':program,'diagnosed_on':date,'area':'Hardware','test_type':'Diagnóstico','measured_result':result,'test_outcome':'Pendiente','symptom':'QA','tests':'Evidencia completa '+result,'conclusion':'Conclusión QA','priority':'Baja','status':'Abierto','resolution':''});assert 'Registro guardado' in t

t,_=request('?page=diagnostics&room='+room);row=row_for(t,eq);emptyrow=row_for(t,empty)
assert t.count('class="equipment-summary"')==2 and 'RAM 0 errores reciente' in row and 'RAM 7 errores anterior' not in row
assert all(x in row for x in ['Disco Bueno 98%','CPU 51 °C','2 ejecuciones'])
assert 'Sin prueba registrada' in emptyrow
assert 'Herramienta &lt;QA&gt;' in t and '<script> QA' not in t
assert t.count('>MemTest86</th>')==1 and t.count('>sensors</th>')==1
# El historial conserva las dos ejecuciones de RAM.
t,_=request('?page=equipment&view='+eq+'&section=diagnostics');assert 'RAM 7 errores anterior' in t and 'RAM 0 errores reciente' in t
assert 'id="components"' not in t
first,_=request('?page=diagnostics');second,_=request('?page=diagnostics&p=2')
assert re.search(r'<thead>(.*?)</thead>',first,re.S)[1]==re.search(r'<thead>(.*?)</thead>',second,re.S)[1]
print('OK: diagnósticos una fila por equipo, herramientas sin duplicados, último por fecha, historial completo y columnas estables')

for stage,date,description in [('Programado','2026-12-10','PROGRAMADO-DESPUES'),('En curso','2026-12-01','PROGRAMADO-ANTES'),('Realizado','2026-01-01','TRABAJO-REALIZADO')]:
 t,_=post('?page=maintenance&edit=0&equipment='+eq,{'action':'save','entity':'maintenance','id':'0','equipment_id':eq,'stage':stage,'scheduled_on':date if stage!='Realizado' else '', 'performed_on':date if stage=='Realizado' else '', 'scope':'Hardware','kind':'Preventivo','action_type':'Limpieza','description':description,'result':'Resultado de limpieza' if stage=='Realizado' else '', 'parts':'','cost':'','next_due':''});assert 'Registro guardado' in t

t,_=request('?page=maintenance&room='+room)
assert t.count('class="card maintenance-device"')==2
assert 'PROGRAMADO-ANTES' in t and 'PROGRAMADO-DESPUES' not in t and 'TRABAJO-REALIZADO' in t
assert 'Sin mantenimientos realizados' in t
filtered,_=request('?page=maintenance&room='+room+'&state=Programado');assert filtered.count('class="card maintenance-device"')==1

t,_=request('?page=equipment&view='+eq+'&section=maintenance')
assert all(x in t for x in ['Programados y en curso','Historial de mantenimientos realizados','PROGRAMADO-DESPUES','PROGRAMADO-ANTES','TRABAJO-REALIZADO'])
assert 'id="components"' not in t

t,_=request('?page=maintenance&edit=0&equipment='+eq+'&stage=Programado')
assert '<option value="Programado" selected' in t and re.search(r'name="performed_on"[^>]*value=""',t)
print('OK: mantenimiento una ficha por equipo, realizados/programados separados, siguiente por fecha y equipo sin tareas visible')
print('Pruebas de vistas completadas. Registros QA solo en la base de pruebas.')
