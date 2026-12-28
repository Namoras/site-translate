import json,sys,re
def cut(f):
    j=json.load(open(f)); t=j[0]['text'] if isinstance(j,list) else j
    t=t[t.index('['+'\n'):]; t=re.split(r'\n\]',t)[0]; a=re.findall(r'"((?:[^"\\]|\\.)*)"',t[1:]); return ''.join(json.loads('"'+x+'"') for x in a)
if __name__=='__main__': print(cut(sys.argv[1]))
