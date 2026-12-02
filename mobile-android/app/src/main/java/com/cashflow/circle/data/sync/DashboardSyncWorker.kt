package com.cashflow.circle.data.sync

import android.content.Context
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import com.cashflow.circle.data.repository.DashboardRepository
import com.cashflow.circle.data.repository.DashboardResult

class DashboardSyncWorker(
    context: Context,
    params: WorkerParameters,
    private val repository: DashboardRepository
) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result = when (val result = repository.refresh()) {
        is DashboardResult.Success -> Result.success()
        is DashboardResult.Offline -> Result.retry()
        is DashboardResult.SignedOut -> Result.success()
        is DashboardResult.Failure -> Result.failure()
    }
}
