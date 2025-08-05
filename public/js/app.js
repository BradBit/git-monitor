// Sync Repository Function
async function syncRepository(repoId) {
    const btn = event.target;
    btn.disabled = true;
    btn.innerHTML = 'Syncing...';

    try {
        const response = await fetch('/api/sync', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({repository_id: repoId})
        });

        const data = await response.json();

        if (data.success) {
            alert(`Sync erfolgreich!\nBranches: ${data.stats.branches}\nCommits: ${data.stats.commits}`);
            location.reload();
        } else {
            alert('Fehler: ' + data.error);
        }
    } catch (error) {
        alert('Netzwerkfehler: ' + error.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Sync';
    }
}

// Toggle Branch Tracking
async function toggleBranchTracking(branchId, isTracked) {
    try {
        const response = await fetch(`/api/branches/${branchId}/toggle`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({is_tracked: !isTracked})
        });

        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        alert('Fehler beim Ändern des Branch-Status');
    }
}

// Delete Repository
async function deleteRepository(repoId) {
    if (!confirm('Repository wirklich löschen? Alle zugehörigen Daten werden entfernt.')) {
        return;
    }

    try {
        const response = await fetch(`/api/repositories/${repoId}`, {
            method: 'DELETE'
        });

        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        alert('Fehler beim Löschen');
    }
}

// Auto-refresh Dashboard every 5 minutes
setInterval(() => {
    if (window.location.pathname === '/') {
        location.reload();
    }
}, 300000);