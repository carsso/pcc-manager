/** Finds the vRacks a PCC and its datacenters are connected to */
export async function loadPccVracks(pccName, ovhapiRoute, { get, getList }) {
    const result = { pcc: null, datacenters: {} };
    const vracks = (await getList(`${ovhapiRoute}/v1/vrack`)) || [];
    await Promise.all(
        vracks.map(async (vrack) => {
            const base = `${ovhapiRoute}/v1/vrack/${vrack.serviceName}`;
            const [pccs, datacenters] = await Promise.all([get(`${base}/dedicatedCloud`), get(`${base}/dedicatedCloudDatacenter`)]);
            if (pccs?.includes(pccName)) {
                result.pcc = vrack;
            }
            for (const name of datacenters || []) {
                if (name.startsWith(`${pccName}_`)) {
                    result.datacenters[name.slice(pccName.length + 1)] = vrack;
                }
            }
        })
    );
    return result;
}

/** Versions the vCenter can be upgraded to */
export async function loadPccUpgrades(pccName, ovhapiRoute, { get }) {
    const versions = await get(`${ovhapiRoute}/v1/dedicatedCloud/${pccName}/vcenterVersion`);
    if (!versions?.currentVersion) return [];
    return [versions.lastMajor, versions.lastMinor]
        .filter((version) => version && version.build != versions.currentVersion.build)
        .map((version) => version.major + version.minor);
}
