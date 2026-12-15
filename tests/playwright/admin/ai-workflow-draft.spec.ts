import { test, expect } from '../support/fixtures';

import { adminTags } from '../support/admin';

test('AI creation shows progress and displays server errors as plain text', { tag: adminTags }, async ({ page }) => {
  await page.addInitScript(() => {
    let config: unknown;
    Object.defineProperty(window, 'ppFutureWorkflowAiDraft', {
      configurable: true,
      get: () => config,
      set: (value: Record<string, unknown>) => { config = { ...value, configured: true }; },
    });
  });
  let releaseResponse = () => {};
  const pendingResponse = new Promise<void>((resolve) => { releaseResponse = resolve; });

  await page.route('**/workflows/ai-draft*', async (route) => {
    await pendingResponse;
    await route.fulfill({
      status: 500,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'internal_server_error', message: '<p>There has been a critical error.</p>' }),
    });
  });
  await page.goto('/wp-admin/edit.php?post_type=ppfuture_workflow');
  await page.getByRole('button', { name: 'Create with AI', exact: true }).click();
  const dialog = page.getByRole('dialog', { name: 'Create with AI' });
  await dialog.getByRole('textbox').fill('Email the site admin when a post is published.');
  await dialog.getByRole('button', { name: 'Create', exact: true }).click();

  try {
    await expect(dialog.getByRole('status')).toContainText('Creating your workflow');
    await expect(dialog.locator('.spinner.is-active')).toBeVisible();
    await expect(dialog.getByRole('button', { name: 'Creating…' })).toBeDisabled();
    await expect(dialog.getByRole('button', { name: 'Cancel' })).toBeDisabled();
    await expect(dialog.getByRole('textbox')).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeVisible();
  } finally {
    releaseResponse();
  }

  await expect(dialog.getByRole('alert')).toHaveText('There has been a critical error.');
  await expect(dialog.getByRole('status')).toHaveCount(0);
  await expect(dialog.getByRole('button', { name: 'Create', exact: true })).toBeEnabled();
});
