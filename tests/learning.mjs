// Run after applying database/migrate.php from main on the isolated test database.
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8083/';
const stamp=Date.now();
function client() {
    let cookie='',csrf='';
    return async (path,fields=null,status=200)=>{
        const body=fields && new FormData();
        if (body) {
            body.append('csrf',csrf);
            for (const [key,value] of Object.entries(fields)) body.append(key,value);
        }
        const r=await fetch(base+path,{body,method:body?'POST':'GET',redirect:'manual',headers:{cookie}});
        assert.equal(r.headers.get('x-commons-test'),'1');
        const html=await r.text();
        assert.equal(r.status,status,path+' '+html.slice(0,300));
        assert.doesNotMatch(html,/Fatal error|Warning:|Notice:/);
        cookie=r.headers.get('set-cookie')?.split(';')[0] ?? cookie;
        csrf=html.match(/name="csrf" value="([^"]+)"/)?.[1] ?? csrf;
        return html;
    };
}
const teacher=client(),student=client(),visitor=client();
const signup=name=>({name,email:name+stamp+'@example.test',password:'DemoTest42!'});
for (const [request,name] of [[teacher,'Instructor'],[student,'Student']]) {
    await request('account.php');
    await request('account.php?mode=register',signup(name),303);
    await request('seller.php');
}
await teacher('listing.php',{title:'Workshop '+stamp,category_id:1,description:'Lab',price:'0',action:'published'},303);
const id=(await teacher('seller.php')).match(/listing.php\?id=(\d+)/)[1];
const manage='materials.php?course='+id;
const learn='learning.php?course='+id;
const save={action:'save',title:'Introduction',kind:'notes',content:'Practice <script>alert(1)</script>'};
await student(manage,null,403);
await student(manage,save,403);
await student(learn,null,403);
await teacher(manage,{...save,preview:'1'},303);
const first=(await teacher(manage)).match(/material.php\?id=(\d+)/)[1];
assert.match(await visitor('material.php?id='+first),/&lt;script&gt;/);
await teacher(manage,{...save,lesson:first,title:'Overview',kind:'exercise',preview:'1'},303);
const video={...save,title:'Video',kind:'video'};
assert.match(await teacher(manage,{...video,content:'https://example.com/watch?v=Rn16ugyorX0'}),/valid YouTube/);
await teacher(manage,{...video,content:'https://youtu.be/Rn16ugyorX0'},303);
const second=Array.from((await teacher(manage)) .matchAll(/material.php\?id=(\d+)/g))[1][1];
await visitor('material.php?id='+second,null,403);
await teacher(manage,{action:'up',lesson:second},303);
assert.equal((await teacher(manage)).match(/material.php\?id=(\d+)/)[1],second);
const pdf={action:'save',title:'Handout',kind:'pdf'};
const file=content=>new File([content],'lesson.pdf',{type:'application/pdf'});
assert.match(await teacher(manage,{...pdf,file:file('fake')}),/valid PDF/);
await teacher(manage,{...pdf,file:file('%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF')},303);
const last=Array.from((await teacher(manage)) .matchAll(/material.php\?id=(\d+)/g))[2][1];
await visitor('pdf.php?id='+last,null,403);
await student('cart.php',{action:'add',course:id},303);
const version=(await student('cart.php')).match(/name="version" value="([^"]+)"/)[1];
await student('cart.php',{action:'checkout',version},303);
assert.match(await student('library.php?status=new'),/Start learning/);
assert.match(await student(learn),/youtube-nocookie.com\/embed\/Rn16ugyorX0/);
assert.match(await student('pdf.php?id='+last+'&download=1'),/^%PDF/);
await student(learn,{lesson:1,action:'complete'},403);
for (let n=0;n<2;n++) await student(learn,{lesson:second,action:'complete'},303);
assert.match(await student('library.php?status=active'),/1 of 3 lessons/);
assert.match(await student(learn),/Overview<\/h2>/);
await student('account.php',{action:'logout'},303);
await student('account.php');
await student('account.php',signup('Student'),303);
assert.match(await student(learn),/33% complete/);
for (const lesson of [first,last]) await student(learn,{lesson,action:'complete'},303);
assert.match(await student('library.php?status=complete'),/100%/);
assert.match(await student('library.php?q=absent'),/No matching/);
await student(learn,{lesson:first,action:'undo'},303);
assert.match(await student('library.php?status=active'),/2 of 3 lessons/);
await teacher(manage,{action:'delete',lesson:last},303);
await student('pdf.php?id='+last,null,403);
await teacher('listing.php?id='+id,{action:'archive'},303);
await visitor('material.php?id='+first,null,403);
assert.match(await student(learn),/50% complete/);
assert.match(await teacher('library.php'),/Your library is ready/);
console.log('Passed lesson editing, ordering, PDF and video access, library filters, progress, persistence and archiving.');
