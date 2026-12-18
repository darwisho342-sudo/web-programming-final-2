// Run on the dedicated test server with a seeded test database.
import assert from 'node:assert/strict';
const base = 'http://127.0.0.1:8083/';
function client() {
    let cookie = '', csrf = '';
    return async (path, data = null, expected = 200) => {
        const response = await fetch(base + path, {
            method: data ? 'POST' : 'GET', redirect:'manual',
            headers:{cookie}, body:data ? new URLSearchParams({csrf,...data}) : undefined
        });
        const body = await response.text();
        assert.equal(response.status, expected, path + ' ' + body.slice(0,250));
        assert.doesNotMatch(body, /Fatal error|Warning:|Notice:/);
        cookie = response.headers.get('set-cookie')?.split(';')[0] ?? cookie;
        csrf = body.match(/name="csrf" value="([^"]+)"/)?.[1] ?? csrf;
        return body;
    };
}
const probe = await fetch(base + 'account.php');
assert.equal(probe.headers.get('x-commons-test'), '1', 'Use the isolated test server');
const seller=client(), buyer=client(), admin=client();
const timestamp=Date.now();
const account = name => ({name,email:name+timestamp+'@example.test',password:'TestDemo42!'});
const register = 'account.php?mode=register';
await buyer('account.php');
await buyer(register,{...account('buyer'),csrf:'invalid'},403);
await buyer(register,account('buyer'),303);
await buyer('seller.php');
await buyer('admin.php',null,403);
await seller(register);
assert.match(await seller(register,account('buyer')), /already registered/);
await seller(register,account('author'),303);
await seller('listing.php');
const listing={title:'Workshop '+timestamp,description:'Practice',price:'8.25',category_id:1,action:'draft'};
await seller('listing.php',listing,303);
const dashboard=await seller('seller.php');
const id=dashboard.match(/listing.php\?id=(\d+)/)[1];
const edit='listing.php?id='+id;
await buyer(edit,null,403);
await buyer(edit,{...listing,action:'archive'},403);
await buyer('cart.php',{action:'add',course:id},303);
assert.doesNotMatch(await buyer('cart.php'),/name="course" value="/);
await seller(edit,{...listing,action:'published'},303);
await seller('cart.php',{action:'add',course:id},303);
assert.match(await seller('cart.php'),/cannot be added/);
await buyer('material.php?id=1');
await buyer('material.php?id=2',null,403);
const add = course=>buyer('cart.php',{action:'add',course},303);
await add(id);
await add(id);
await add(1);
const version = async()=> (await buyer('cart.php')).match(/name="version" value="([^"]+)"/)[1];
const buy = version=>buyer('cart.php',{action:'checkout',version},303);
const stale=await version();
await seller(edit,{...listing,price:'9.50',action:'published'},303);
await buy(stale);
assert.match(await buyer('cart.php'), /cart changed/);
assert.match(await buyer('orders.php'), /No purchases/);
await buyer('cart.php',{action:'remove',course:1},303);
assert.doesNotMatch(await buyer('cart.php'),/name="course" value="1"/);
await add(1);
const current=await version();
await buy(current);
await buy(current);
const orders=await buyer('orders.php');
assert.equal(orders.split(listing.title).length,2);
assert.match(orders,/Java for Beginners/);
await buyer('account.php',{action:'logout'},303);
await buyer('orders.php',null,303);
await buyer('account.php');
await buyer('account.php',account('buyer'),303);
assert.match(await buyer('material.php?id=2'),/prints 123/);
await add(1);
assert.match(await buyer('cart.php'),/cannot be added/);
await admin('account.php');
await admin('account.php',{email:'maya@example.test',password:'DemoMaya42!'},303);
await admin('admin.php');
await admin('admin.php',{action:'archive',course:id},303);
assert.doesNotMatch(await seller('seller.php'),new RegExp(listing.title));
assert.match(await seller('seller.php'),/\$9\.50/);
assert.match(await buyer('orders.php'),new RegExp(listing.title));
await seller('listing.php',listing,303);
const second=(await seller('seller.php')).match(/listing.php\?id=(\d+)/)[1];
await seller('listing.php?id='+second,{action:'archive'},303);
assert.doesNotMatch(await seller('seller.php'),new RegExp(listing.title));
// Profile and authentication
await buyer('profile.php',{action:'profile',name:'Reader',email:account('buyer').email},303);
assert.match(await buyer('profile.php'),/Reader/);
assert.match(await buyer('profile.php',{action:'profile',name:'Reader',email:account('other').email}),/current password/);
await buyer('profile.php',{action:'password',current:account('buyer').password,password:'NewPassword42!',confirm:'NewPassword42!'},303);
await buyer('seller.php');
await buyer('account.php',{action:'logout'},303);
await buyer('account.php');
await buyer('account.php',{email:account('buyer').email,password:'NewPassword42!'},303);
await buyer('cart.php');

// Sales history and permissions
for (const period of ['day','week','month']) {
    assert.match(await seller('sales.php?period='+period),/\$9\.50/);
    assert.match(await seller('sales.php?csv=1&period='+period),/9\.50/);
}
await seller('seller.php',{action:'restore',course:id},403);
await seller('seller.php',{action:'restore',course:second},303);
await seller('seller.php',{action:'copy',course:second},303);
assert.match(await seller('seller.php?status=draft'),/Copy of Workshop/);
const people='admin.php?tab=people&q='+account('buyer').email;
const userId=(await admin(people)).match(/name="id" value="(\d+)"/)[1];
await admin(people,{action:'suspend',id:userId},303);
await buyer('orders.php',null,303);
await buyer('material.php?id=2',null,403);
await admin(people,{action:'reactivate',id:userId},303);
await buyer('account.php',{email:account('buyer').email,password:'NewPassword42!'},303);
await buyer('cart.php');

// Discounted and free checkout
const coupons='admin.php?tab=coupons';
const code='SAVE'+timestamp;
await admin(coupons,{action:'coupon',code,percent:20},303);
await add(2);
await buyer('cart.php',{action:'apply',code},303);
assert.match(await buyer('cart.php'),/\$5\.20/);
const discounted=await version();
await admin(coupons,{action:'toggle',code},303);
await buy(discounted);
assert.match(await buyer('cart.php'),/cart changed/);
await admin(coupons,{action:'toggle',code},303);
await buy(await version());
const receipt=(await buyer('orders.php')).match(/receipt.php\?order=[A-F0-9]+/g);
let found=false;
for (const link of new Set(receipt)) {
    const text=await buyer(link);
    if (text.includes(code)) {
        assert.match(text,/\$5\.20/);
        found=true;
    }
    await seller(link,null,404);
}
assert.ok(found);
await admin(coupons,{action:'coupon',code:'FREE'+timestamp,percent:100},303);
await add(3);
await buyer('cart.php',{action:'apply',code:'FREE'+timestamp},303);
assert.match(await buyer('cart.php'),/Enroll for free/);
await buy(await version());
assert.match(await buyer('orders.php'),/\$0\.00/);
const guest=client();
await guest('account.php');
const bad={email:account('unknown').email,password:'Wrong'};
for(let i=0;i<5;i++) await guest('account.php',bad);
await guest('account.php',bad,429);
console.log('Passed profile, reports, restoration, account suspension, coupons, receipts and sign-in limits.');
console.log('Passed accounts, ownership, moderation, listings, checkout, access and sales tests.');
