// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 3: Fetch Campaign Updates with Pagination
async function getCampaignUpdates(campaignId, page = 1, limit = 10) {
  try {
    const response = await fetch(
      `${givehub.api.baseUrl}/updates?campaignId=${campaignId}&page=${page}&limit=${limit}`
    );

    const data = await response.json();
    return data;
  } catch (error) {
    console.error('Failed to fetch updates:', error);
    throw error;
  }
}

