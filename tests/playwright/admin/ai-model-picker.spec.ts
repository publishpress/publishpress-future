import { test, expect } from '../support/fixtures';

import { adminTags } from '../support/admin';

test('AI models are grouped by provider and retain the exact selection', { tag: adminTags }, async ({ page }) => {
  const value = (provider: string, model: string) => JSON.stringify({ provider, model });
  await page.route('**/workflows/ai-models*', async (route) => {
    await route.fulfill({ json: {
      providers: [
        { id: 'openai', label: 'OpenAI', models: [
          { id: 'gpt-4.1-mini', label: 'GPT 4.1 mini', value: value('openai', 'gpt-4.1-mini') },
        ] },
        { id: 'other', label: 'Other provider', models: [
          { id: 'gpt-4.1-mini', label: 'Shared model ID', value: value('other', 'gpt-4.1-mini') },
        ] },
      ], failedProviders: [],
    } });
  });
  await page.goto('/wp-admin/admin.php?page=publishpress-future-settings&tab=advanced');
  const select = page.getByLabel('Model', { exact: true });
  await expect(select).toBeEnabled();
  await expect(select.locator('optgroup')).toHaveCount(2);
  await select.selectOption(value('other', 'gpt-4.1-mini'));
  await expect(select).toHaveValue(value('other', 'gpt-4.1-mini'));
  await expect(page.locator('input#future-ai-workflow-model')).toHaveCount(0);
});

test('AI model discovery failures do not clear the saved model', { tag: adminTags }, async ({ page }) => {
  await page.route('**/workflows/ai-models*', async (route) => {
    await route.fulfill({ json: { providers: [], failedProviders: ['openai'] } });
  });
  await page.goto('/wp-admin/admin.php?page=publishpress-future-settings&tab=advanced');
  await expect(page.getByLabel('Model', { exact: true })).toBeDisabled();
  await expect(page.getByRole('button', { name: 'Retry loading models' })).toBeVisible();
  await expect(page.locator('#future-ai-workflow-model-status')).toContainText('could not be loaded');
});
