// Test extraction JS
const BASE_URL = '/atelier/public/';

// Test simple
function testFunc() {
  const formData = new URLSearchParams();
  formData.append('name', 'test');
  
  fetch(`${BASE_URL}test.php`, {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      console.log('ok');
    } else {
      console.log('error');
    }
  });
}

console.log('Test OK');
