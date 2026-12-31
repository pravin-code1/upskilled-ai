import json
import sys

f = open(r'C:\Antigravity\Upskilled AI\upskilled lovable\upskilled.ai-20260804T171047-mobile3.html', encoding='utf-8')
text = f.read()
f.close()

start = text.find('window.__LIGHTHOUSE_JSON__ = ')
end = text.find(';</script>', start)
data = json.loads(text[start + len('window.__LIGHTHOUSE_JSON__ = '):end])
audits = data['audits']

print('=== CORE METRICS ===')
for k in ['first-contentful-paint', 'largest-contentful-paint', 'total-blocking-time',
           'cumulative-layout-shift', 'speed-index', 'interactive', 'server-response-time']:
    if k in audits:
        a = audits[k]
        print(f'  {k}: {a.get("displayValue")} (score: {a.get("score")})')

print('\n=== RENDER BLOCKING ===')
items = audits.get('render-blocking-insight', {}).get('details', {}).get('items', [])
for i in items:
    url = i['url'].split('/')[-1][:70]
    print(f'  {url}  bytes:{i.get("totalBytes")}  wasted:{i.get("wastedMs")}ms')

print('\n=== BOOTUP TIME (JS execution) ===')
items2 = audits.get('bootup-time', {}).get('details', {}).get('items', [])
for i in items2:
    url = i['url'].split('/')[-1][:70]
    print(f'  {url}  total:{i.get("total",0):.0f}ms  scripting:{i.get("scripting",0):.0f}ms')

print('\n=== UNUSED JS ===')
items3 = audits.get('unused-javascript', {}).get('details', {}).get('items', [])
for i in items3:
    url = i['url'].split('/')[-1][:70]
    print(f'  {url}  wasted:{i.get("wastedBytes",0)//1024}KB')

print('\n=== MAIN THREAD WORK ===')
items4 = audits.get('mainthread-work-breakdown', {}).get('details', {}).get('items', [])
for i in items4:
    print(f'  {i["groupLabel"]}: {i["duration"]:.0f}ms')

print('\n=== UNUSED CSS ===')
items5 = audits.get('unused-css-rules', {}).get('details', {}).get('items', [])
for i in items5:
    url = i['url'].split('/')[-1][:70]
    print(f'  {url}  wasted:{i.get("wastedBytes",0)//1024}KB')

print('\n=== LCP ELEMENT ===')
lcp = audits.get('largest-contentful-paint-element', {}).get('details', {})
print(json.dumps(lcp.get('items', []), indent=2, default=str))
