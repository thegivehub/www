// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 6: Upload Media for Campaign Update
async function uploadUpdateMedia(campaignId, file) {
  try {
    const token = localStorage.getItem('accessToken');
    const formData = new FormData();
    formData.append('media', file);
    formData.append('campaignId', campaignId);

    const response = await fetch(`${givehub.api.baseUrl}/updates/media`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${token}`
      },
      body: formData
    });

    const data = await response.json();
    return data.mediaUrl;
  } catch (error) {
    console.error('Media upload failed:', error);
    throw error;
  }
}

