import {
    test,
    expect,
    gotoGrid,
    resetGrid,
    searchGrid,
    getRow,
    getRows,
    getRowId,
    createTaxClass,
    openEditForm,
    deleteTaxClasses,
    clickRowDelete,
    clickButton,
    expectMessage,
    waitForLokiPost,
    uniqueName,
    GRID_PATH,
} from '@yireo-taxclassmanager/tax-class-manager';

test.describe('Deleting tax classes', function () {
    const createdNames: string[] = [];

    test.afterEach(async function ({page}) {
        await deleteTaxClasses(page, createdNames.splice(0));
    });

    test('deletes a tax class via the row action', async function ({page}) {
        const name = uniqueName('PW Row Delete');
        createdNames.push(name);
        await createTaxClass(page, name, 'CUSTOMER');

        await searchGrid(page, name);
        const deleteRequest = page.waitForRequest(request => request.url().includes('taxclass/delete'));
        await clickRowDelete(page, name);

        const request = await deleteRequest;
        expect(request.method()).toBe('POST');
        expect(request.postData()).toContain('form_key=');

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'success', 'The tax class has been deleted.');
        await expect(getRow(page, name)).toHaveCount(0);
    });

    test('keeps a tax class when the row delete is not confirmed', async function ({page}) {
        const name = uniqueName('PW Row Delete Cancel');
        createdNames.push(name);
        await createTaxClass(page, name, 'CUSTOMER');

        await searchGrid(page, name);
        await clickRowDelete(page, name, false);

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expect(getRow(page, name)).toHaveCount(1);
    });

    test('deletes a tax class from the edit form', async function ({page}) {
        const name = uniqueName('PW Form Delete');
        createdNames.push(name);
        await createTaxClass(page, name, 'PRODUCT');
        await openEditForm(page, name);

        await clickButton(page, 'Delete');
        await expect(page).toHaveURL(new RegExp(GRID_PATH));

        await expect(async () => {
            await gotoGrid(page);
            await expect(getRow(page, name)).toHaveCount(0);
        }).toPass();
    });

    test('deletes multiple tax classes via the mass action', async function ({page}) {
        const prefix = uniqueName('PW Mass Delete');
        const names = [prefix + ' A', prefix + ' B'];
        createdNames.push(...names);
        for (const name of names) {
            await createTaxClass(page, name, 'CUSTOMER');
        }

        await searchGrid(page, prefix);
        await expect(getRows(page)).toHaveCount(2);
        for (const name of names) {
            await getRow(page, name).locator('input[data-row-id]').check();
        }

        await expect(page.getByText(/records found/)).toContainText('(2 selected)');
        await page.locator('button[title="Select Items"]').click();
        await page.locator('.action-menu-items').getByText('Delete', {exact: true}).click();

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'success', '2 tax class(es) have been deleted.');
        await searchGrid(page, prefix);
        await expect(getRows(page)).toHaveCount(0);
    });

    test('refuses to delete the default product tax class from the edit form', async function ({page}) {
        await resetGrid(page);
        await openEditForm(page, 'Taxable Goods');

        const response = waitForLokiPost(page);
        await clickButton(page, 'Delete');
        await response;

        await expectMessage(page, 'error', /used in the tax configuration as a default tax class/);
        await expect(page).not.toHaveURL(new RegExp(GRID_PATH));

        await gotoGrid(page);
        await searchGrid(page, 'Taxable Goods');
        await expect(getRow(page, 'Taxable Goods')).toHaveCount(1);
    });

    test('reports a tax class in use while the mass action deletes the others', async function ({page}) {
        const name = uniqueName('PW Mass Delete Retail Customer');
        createdNames.push(name);
        await createTaxClass(page, name, 'CUSTOMER');

        await resetGrid(page);
        await searchGrid(page, 'Retail Customer');
        const retailCustomerRow = getRows(page).filter({has: page.getByText('Retail Customer', {exact: true})});
        const retailCustomerId = await retailCustomerRow.locator('input[data-row-id]').getAttribute('data-row-id');
        await retailCustomerRow.locator('input[data-row-id]').check();
        await getRow(page, name).locator('input[data-row-id]').check();

        await expect(page.getByText(/records found/)).toContainText('(2 selected)');
        await page.locator('button[title="Select Items"]').click();
        await page.locator('.action-menu-items').getByText('Delete', {exact: true}).click();

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'success', '1 tax class(es) have been deleted.');
        await expectMessage(page, 'error', `Tax class ${retailCustomerId}: You cannot delete this tax class`);

        await searchGrid(page, name);
        await expect(getRows(page)).toHaveCount(0);
        await searchGrid(page, 'Retail Customer');
        await expect(page.locator(`input[data-row-id="${retailCustomerId}"]`)).toHaveCount(1);
    });

    test('refuses to delete a tax class that is still in use', async function ({page}) {
        await resetGrid(page);
        await searchGrid(page, 'Retail Customer');
        const rowId = await getRowId(page, 'Retail Customer');

        await clickRowDelete(page, 'Retail Customer');

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        // Retail Customer is the default customer tax class; Magento also refuses because of tax rules or customer groups
        await expectMessage(page, 'error', /You cannot delete this tax class because it is used in/);

        await searchGrid(page, 'Retail Customer');
        await expect(page.locator(`input[data-row-id="${rowId}"]`)).toHaveCount(1);
    });
});
