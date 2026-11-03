#!/usr/bin/env python3
"""Adapter contract checks using synthetic responses, no model or database writes.
Run with a container mounting the current source: --container airport-ollama-test.
"""
import argparse, json, subprocess, threading
from http.server import BaseHTTPRequestHandler, HTTPServer
p=argparse.ArgumentParser();p.add_argument('--container',required=True);args=p.parse_args()
state={}
class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def do_POST(self):
        payload=json.loads(self.rfile.read(int(self.headers['Content-Length'])))
        assert self.path=='/api/chat'
        assert payload['stream'] is False and payload['think']=='low'
        assert payload['options']['num_ctx']==4096 and 'tools' not in payload
        assert len(payload['messages'])==2
        state['calls']+=1
        self.send_response(state.get('status',200));self.end_headers()
        self.wfile.write(state['raw'])
server=HTTPServer(('0.0.0.0',18098),Handler)
threading.Thread(target=server.serve_forever,daemon=True).start()
code="define('APP_ROOT',getcwd()); require 'app/chatbot.php'; echo json_encode(chatbot_ollama('합성 질문', [['title'=>'시험 안내','excerpt'=>'시험 자료','url'=>'/search.php']]));"
def call(raw, expected, status=200, url='http://host.docker.internal:18098',model='gpt-oss:20b'):
    state.update(raw=raw,status=status,calls=0)
    result=subprocess.run(['docker','exec','-e','AIRPORT_OLLAMA_URL='+url,'-e','AIRPORT_OLLAMA_MODEL='+model,args.container,'php','-r',code],capture_output=True,text=True,check=True)
    assert json.loads(result.stdout)==expected, result.stdout
    return state['calls']
def response(**kw):
    obj={'done':True,'done_reason':'stop','message':{'content':'안내 답변','thinking':'PRIVATE_REASONING'}};obj.update(kw)
    return json.dumps(obj).encode()
try:
    assert call(response(),'안내 답변')==1
    call(response(message={'content':'안내 https://bad.example/test'}),'안내 [링크 생략]')
    call(response(done=False),None)
    call(response(done_reason='length'),None)
    call(response(message={'thinking':'PRIVATE_REASONING'}),None)
    call(response(message={'content':'','tool_calls':[]}),None)
    call(response(message={'content':'답변','tool_calls':[{'name':'tool'}]}),None)
    call(b'{broken',None)
    call(b'x'*100001,None)
    call(response(),None,status=500)
    call(response(),None,status=302)
    for url in ['http://example.com','http://host.docker.internal:18098/path','http://user@host.docker.internal:18098','http://host.docker.internal:18098?x=1']:
        assert call(response(),None,url=url)==0
    assert call(response(),None,model='gpt-oss:20b-cloud')==0
    assert call(response(),None,model='gpt-oss:20b\r\nx:1')==0
    print('PASS: 17 synthetic adapter cases; bounded response, endpoint/model validation, no reasoning/tools, error fallback')
finally: server.shutdown();server.server_close()
