// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 5: Track Impact Metrics
async function updateImpactMetrics(campaignId, metrics) {
  try {
    const token = localStorage.getItem('accessToken');
    const response = await fetch(`${givehub.api.baseUrl}/impactmetrics/${campaignId}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      },
      body: JSON.stringify({
        metrics: metrics.map(metric => ({
          name: metric.name,
          value: metric.value,
          unit: metric.unit,
          verificationMethod: metric.verificationMethod
        }))
      })
    });

    const data = await response.json();
    return data;
  } catch (error) {
    console.error('Failed to update impact metrics:', error);
    throw error;
  }
}

// Track Impact
const trackImpact = async (campaignId) => {
  const metrics = [
    {
      name: 'People with Water Access',
      value: 250,
      unit: 'individuals',
      verificationMethod: 'community_survey'
    },
    {
      name: 'Daily Water Output',
      value: 5000,
      unit: 'liters',
      verificationMethod: 'flow_meter'
    }
  ];

  try {
    await updateImpactMetrics(campaignId, metrics);
    console.log('Impact metrics updated successfully');
  } catch (error) {
    console.error('Failed to update impact metrics:', error);
  }
};

