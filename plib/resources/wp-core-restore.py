#!/usr/bin/env python3
"""Restore staged core bytes only. No PHP execution; anchored, no-follow directory descriptors."""
import os,sys,json,hashlib,stat,secrets,re,base64
LIMIT=8388608

def digest(fd):
 h=hashlib.sha256();size=0
 while True:
  b=os.read(fd,1048576)
  if not b:break
  size+=len(b)
  if size>LIMIT:raise ValueError('File exceeds repair limit')
  h.update(b)
 return h.hexdigest()

def valid(name,native=False):
 parts=name.split('/')
 return bool(name) and all(p not in ('','.','..') for p in parts) and not name.startswith('/') and '\\' not in name and '\x00' not in name and ((native and re.search(r'\.php[0-9]?$',name,re.I) is not None) or (not native and (name.startswith(('wp-admin/','wp-includes/')) or name in ('index.php','license.txt','readme.html','xmlrpc.php') or ('/' not in name and name.startswith('wp-') and name.endswith('.php') and name!='wp-config.php'))))

def run(directory,rollback=False,native=False):
 with open(os.path.join(directory,'payload.json')) as f:p=json.load(f)
 root=p['root'];rfd=os.open(root,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW);rs=os.fstat(rfd)
 if [rs.st_dev,rs.st_ino]!=p['root_identity']:raise ValueError('Website root changed')
 parents={'':rfd};entries=[];committed=[]
 def parent(name):
  parts=name.split('/')[:-1];key='';fd=rfd
  for part in parts:
   key=key+'/'+part if key else part
   if key not in parents:parents[key]=os.open(part,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW,dir_fd=fd)
   fd=parents[key]
  # Refuse renamed directory paths while keeping all accesses anchored to open descriptors.
  if os.path.exists('/proc/self/fd') and os.path.realpath('/proc/self/fd/'+str(fd))!=os.path.join(root,*parts):raise ValueError('Parent directory changed')
  return fd
 def snapshot(fd,name):
  try:f=os.open(name,os.O_RDONLY|os.O_NOFOLLOW|os.O_NONBLOCK,dir_fd=fd)
  except FileNotFoundError:return None
  try:
   before=os.fstat(f)
   if not stat.S_ISREG(before.st_mode) or before.st_size>LIMIT or (native and before.st_nlink!=1):raise ValueError('Unsafe core file')
   sha=digest(f);after=os.fstat(f)
   if (before.st_size,before.st_mtime_ns,before.st_ctime_ns)!=(after.st_size,after.st_mtime_ns,after.st_ctime_ns):raise ValueError('Core file changed')
   attrs={}
   if native and hasattr(os,'listxattr'):
    attrs={k:base64.b64encode(os.getxattr(f,k)).decode('ascii') for k in os.listxattr(f)}
   return {'xattrs':attrs,'sha256':sha,'uid':before.st_uid,'gid':before.st_gid,'mode':stat.S_IMODE(before.st_mode)&0o777,'dev':before.st_dev,'ino':before.st_ino}
  finally:os.close(f)
 def write(fd,name,source,meta):
  tmp='.stingyscan-core-'+secrets.token_hex(16)+'.tmp';f=os.open(tmp,os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW,0o600,dir_fd=fd)
  try:
   with open(source,'rb') as src:
    while True:
     b=src.read(1048576)
     if not b:break
     view=memoryview(b)
     while view:
      n=os.write(f,view);view=view[n:]
   if os.geteuid()==0:os.fchown(f,meta['uid'],meta['gid'])
   for key,value in meta.get('xattrs',{}).items():os.setxattr(f,key,base64.b64decode(value))
   os.fchmod(f,meta['mode']);os.fsync(f);os.close(f);f=None
   os.replace(tmp,name,src_dir_fd=fd,dst_dir_fd=fd);os.fsync(fd)
  finally:
   if f is not None:os.close(f)
   try:os.unlink(tmp,dir_fd=fd)
   except FileNotFoundError:pass
 def journal():
  f=os.open(os.path.join(directory,'backup.json.tmp'),os.O_WRONLY|os.O_CREAT|os.O_TRUNC|os.O_NOFOLLOW,0o600)
  with os.fdopen(f,'w') as out:json.dump({'root':root,'entries':entries},out);out.flush();os.fsync(out.fileno())
  os.replace(os.path.join(directory,'backup.json.tmp'),os.path.join(directory,'backup.json'))
  bfd=os.open(directory,os.O_RDONLY|os.O_DIRECTORY|os.O_NOFOLLOW)
  try:os.fsync(bfd)
  finally:os.close(bfd)
 def undo(items):
  ok=True
  for e in reversed(items):
   try:
    fd=parent(e['file']);name=e['file'].split('/')[-1];now=snapshot(fd,name)
    if (now is None and e['before'] is None) or (now is not None and e['before'] is not None and now['sha256']==e['before']['sha256']):continue
    if not now or now['sha256']!=e['new_sha256']:raise ValueError('File changed after restore')
    if e['before'] is None:os.unlink(name,dir_fd=fd);os.fsync(fd)
    else:write(fd,name,os.path.join(directory,e['original']),e['before'])
   except Exception:ok=False
  return ok
 try:
  if rollback:
   with open(os.path.join(directory,'backup.json')) as f:entries=json.load(f)['entries']
   if any(not valid(e['file'],native) for e in entries):raise ValueError('Invalid backup')
   return {'ok':undo(entries),'rollback':True}
  old_total=0
  if len(p['files'])<1 or len(p['files'])>100:raise ValueError('Selection limit')
  # All originals and their manifest are saved before the first replacement.
  for i,item in enumerate(p['files']):
   name=item['file']
   if not valid(name,native):raise ValueError('Invalid core path')
   fd=parent(name);base=name.split('/')[-1];before=snapshot(fd,base)
   if item['state']=='missing':
    if before is not None:raise ValueError('Missing file appeared')
   elif item['state']!='changed' or before is None or before['sha256']!=item['sha256']:raise ValueError('Core file changed since preview')
   staged=os.path.join(directory,item['staged']);sf=os.open(staged,os.O_RDONLY|os.O_NOFOLLOW)
   try:newsha=digest(sf)
   finally:os.close(sf)
   if newsha!=item['new_sha256']:raise ValueError('Staged reference changed')
   original='original-'+str(i)
   if before is not None:
    old_total+=os.stat(base,dir_fd=fd,follow_symlinks=False).st_size
    if old_total>134217728:raise ValueError('Backup limit exceeded')
    old=os.open(base,os.O_RDONLY|os.O_NOFOLLOW|os.O_NONBLOCK,dir_fd=fd);osb=os.fstat(old)
    if not stat.S_ISREG(osb.st_mode) or (osb.st_dev,osb.st_ino)!=(before['dev'],before['ino']):os.close(old);raise ValueError('Original changed')
    backup=os.open(os.path.join(directory,original),os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW,0o600)
    try:
     h=hashlib.sha256();size=0
     while True:
      b=os.read(old,1048576)
      if not b:break
      size+=len(b)
      if size>LIMIT:raise ValueError('Original exceeds repair limit')
      h.update(b);view=memoryview(b)
      while view:n=os.write(backup,view);view=view[n:]
     os.fsync(backup)
     if h.hexdigest()!=before['sha256']:raise ValueError('Original changed during backup')
    finally:os.close(old);os.close(backup)
   entries.append(dict(item,before=before,original=original))
  journal()
  for e in entries:
   fd=parent(e['file']);name=e['file'].split('/')[-1]
   if snapshot(fd,name)!=e['before']:raise ValueError('Core file changed before replacement')
   meta=e['before'] or {'uid':rs.st_uid,'gid':rs.st_gid,'mode':0o644}
   # Mark intent first: crash recovery checks actual new hashes before touching anything.
   write(fd,name,os.path.join(directory,e['staged']),meta);committed.append(e)
   if snapshot(fd,name)['sha256']!=e['new_sha256']:raise ValueError('Post-write verification failed')
  return {'ok':True,'restored':len(committed)}
 except Exception:
  return {'ok':False,'restored':len(committed),'rollback_complete':undo(committed),'error':'Core restoration failed; review the backup and scan again.'}
 finally:
  for fd in parents.values():os.close(fd)

if __name__=='__main__':
 try:result=run(sys.argv[1],'--rollback' in sys.argv[2:],'--native' in sys.argv[2:])
 except Exception:result={'ok':False,'error':'Core restoration failed; review the backup and scan again.'}
 print(json.dumps(result))
