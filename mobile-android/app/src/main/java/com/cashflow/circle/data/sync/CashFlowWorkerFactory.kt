package com.cashflow.circle.data.sync

import android.content.Context
import androidx.work.ListenableWorker
import androidx.work.WorkerFactory
import androidx.work.WorkerParameters
import com.cashflow.circle.data.repository.DashboardRepository
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class CashFlowWorkerFactory @Inject constructor(
    private val repository: DashboardRepository
) : WorkerFactory() {
    override fun createWorker(
        appContext: Context,
        workerClassName: String,
        workerParameters: WorkerParameters
    ): ListenableWorker? = when (workerClassName) {
        DashboardSyncWorker::class.java.name -> DashboardSyncWorker(appContext, workerParameters, repository)
        else -> null
    }
}
