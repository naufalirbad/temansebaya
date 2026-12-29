// public/js/temansebaya.js
// Script khusus pengiriman pesan Real-Time Live Chat via AJAX Fetch ke Laravel Controller

async function sendLiveChatMessage(curhatId, messageText, csrfToken) {
  const response = await fetch(`/curhat/${curhatId}/message`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json'
    },
    body: JSON.stringify({ message: messageText })
  });

  if (!response.ok) {
    throw new Error('Gagal mengirim pesan Live Chat');
  }
  return await response.json();
}
