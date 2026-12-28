<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/UnitTest/Assert');
  $this->Load_Lib  ('/UnitTest/Assert');

  Use WLib\UnitTest\C_Assert;
  Use WLib\UnitTest\T_Compare;
  Use WLib\UnitTest\Assert;

  Class Test_UnitTest_Assert Extends C_UnitTest_Case
  {
    Function CheckVal($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Assert->SetContext($this->Test_GetContext());
      $Res   =$this->AssertTrue($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    // Expected failures must not flood the test log with backtraces.
    Function Quiet($Fn)
    {
      $Logger=$this->Object_GetLoader()->GetLogger();
      $Was   =$Logger->IsDisabled();
      $Logger->Disable();
      Try
      {
        Return $Fn();
      }
      Finally
      {
        $Logger->Enable(!$Was);
      }
    }

    Function TestCore()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $A   =$this->Create_Object('/UnitTest/Assert', ['Context'=>$Ctx]);

      $Ctx->SetFailed(False);
      $this->CheckVal('True(True) passes'            , $A->True(True)===False && !$Ctx->IsFailed);
      $this->CheckVal('True(1) fails'                , $this->Quiet(Fn()=>$A->True(1))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('False(False) passes'          , $A->False(False)===False && !$Ctx->IsFailed);
      $this->CheckVal('False(0) fails'               , $this->Quiet(Fn()=>$A->False(0))===True);
      $Ctx->SetFailed(False);
      $this->CheckVal('Null(null) passes'            , $A->Null(Null)===False && !$Ctx->IsFailed);
      $this->CheckVal('Null(0) fails'                , $this->Quiet(Fn()=>$A->Null(0))===True);
      $Ctx->SetFailed(False);
      $this->CheckVal('Equals(1,1) passes'           , $A->Equals(1, 1)===False && !$Ctx->IsFailed);
      $this->CheckVal('Equals(1,"1") fails'          , $this->Quiet(Fn()=>$A->Equals(1, '1'))===True);
      $this->CheckVal('Equals with comparer passes'  , $A->Equals(1, '1', '', T_Compare::Cast('Int'))===False);
      $this->CheckVal('NotEquals(1,2) passes'        , $A->NotEquals(1, 2)===False);
      $this->CheckVal('NotEquals(1,1) fails'         , $this->Quiet(Fn()=>$A->NotEquals(1, 1))===True);
      $Ctx->SetFailed(False);
      $this->CheckVal('Delta passes'                 , $A->EqualsWithDelta(0.1+0.2, 0.3, 1e-9)===False && !$Ctx->IsFailed);
      $this->CheckVal('Delta fails'                  , $this->Quiet(Fn()=>$A->EqualsWithDelta(0.1+0.2, 0.3, 1e-20))===True);
      $Ctx->SetFailed(False);
      $this->CheckVal('Same(1,1) passes'             , $A->Same(1, 1)===False && !$Ctx->IsFailed);
      $this->CheckVal('Same(1,"1") fails'            , $this->Quiet(Fn()=>$A->Same(1, '1'))===True);
      $this->CheckVal('NotSame(1,"1") passes'        , $A->NotSame(1, '1')===False);
      $this->CheckVal('NotSame(1,1) fails'           , $this->Quiet(Fn()=>$A->NotSame(1, 1))===True);
      $Ctx->SetFailed(False);
      $this->CheckVal('Ok(1) passes'                 , $A->Ok(1)===False && !$Ctx->IsFailed);
      $this->CheckVal('Ok(0) fails'                  , $this->Quiet(Fn()=>$A->Ok(0))===True);

      $A->Dispose();
      $Case->Dispose();
    }

    Function TestContext()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $A   =$this->Create_Object('/UnitTest/Assert', ['Context'=>$Ctx]);

      $Ctx->SetFailed(True);
      $A->Reset();
      $this->CheckVal('Reset clears context'         , !$Ctx->IsFailed);
      $this->CheckVal('Context implements report'     , $Ctx InstanceOf \WLib\UnitTest\I_Report);
      $this->CheckVal('Case is not report'            , !($Case InstanceOf \WLib\UnitTest\I_Report));
      $Ctx->SetFailed(True);
      $A->Reset();
      $this->CheckVal('legacy SetFailed still works' , !$Ctx->IsFailed);
      $A->SetContext($Ctx);
      $this->CheckVal('Get() is singleton'           , C_Assert::Get()===C_Assert::Get());

      $A->Dispose();
      $Case->Dispose();
    }

    Function TestStrict()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $A   =$this->Create_Object('/UnitTest/Assert', ['Context'=>$Ctx]);

      $O1=(Object)['a'=>1];
      $O2=(Object)['a'=>1];
      $this->CheckVal('Same(NAN,NAN) passes'         , $A->Same(NAN, NAN)===False);
      $this->CheckVal('NotSame(NAN,NAN) fails'       , $this->Quiet(Fn()=>$A->NotSame(NAN, NAN))===True);
      $this->CheckVal('Same distinct objects fails'  , $this->Quiet(Fn()=>$A->Same($O1, $O2))===True);
      $this->CheckVal('NotSame distinct objects'     , $A->NotSame($O1, $O2)===False);
      $this->CheckVal('Same same object passes'      , $A->Same($O1, $O1)===False);

      $A->Reset();
      $A->Dispose();
      $Case->Dispose();
    }

    Function TestFacade()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $Old =C_Assert::Get()->GetContext();

      $Ctx->SetFailed(False);
      Assert::SetContext($Ctx);
      $this->CheckVal('static True(True) passes'     , Assert::True(True)===False && !$Ctx->IsFailed);
      $this->CheckVal('static True(1) fails'         , $this->Quiet(Fn()=>Assert::True(1))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('static Equals(1,1) passes'    , Assert::Equals(1, 1)===False);
      $this->CheckVal('static Same(1,1) passes'      , Assert::Same(1, 1)===False);
      Assert::Comparer(['Delta'=>1e-9]);
      $this->CheckVal('static comparer applied'      , Assert::Equals(0.1+0.2, 0.3)===False);
      Assert::Comparer(T_Compare::Root());
      $this->CheckVal('static Throws passes'         , Assert::Throws(Fn()=>Throw New \RuntimeException('x'), \RuntimeException::class)===False);
      $Ctx->SetFailed(False);
      $this->CheckVal('static Throws fails'          , $this->Quiet(Fn()=>Assert::Throws(Fn()=>Null))===True && $Ctx->IsFailed);

      Assert::SetContext($Old);
      $Case->Dispose();
    }

    Function TestTrait()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $Old =C_Assert::Get()->GetContext();
      C_Assert::Get()->SetContext($Ctx);

      $Ctx->SetFailed(False);
      $this->CheckVal('AssertTrue(True) passes'      , $Case->AssertTrue(True)===False && !$Ctx->IsFailed);
      $this->CheckVal('AssertTrue(1) fails'          , $this->Quiet(Fn()=>$Case->AssertTrue(1))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('AssertFalse(False) passes'    , $Case->AssertFalse(False)===False && !$Ctx->IsFailed);
      $this->CheckVal('AssertNull(null) passes'      , $Case->AssertNull(Null)===False);
      $this->CheckVal('AssertEquals(1,1) passes'     , $Case->AssertEquals(1, 1)===False);
      $this->CheckVal('AssertSame(1,1) passes'       , $Case->AssertSame(1, 1)===False);
      $this->CheckVal('AssertSame(1,"1") fails'      , $this->Quiet(Fn()=>$Case->AssertSame(1, '1'))===True);
      $this->CheckVal('AssertNotSame(1,1) fails'     , $this->Quiet(Fn()=>$Case->AssertNotSame(1, 1))===True);
      $this->CheckVal('AssertNotSame(1,"1") passes'  , $Case->AssertNotSame(1, '1')===False);
      $Ctx->SetFailed(False);
      $this->CheckVal('AssertEqualsWithDelta'        , $Case->AssertEqualsWithDelta(0.1+0.2, 0.3, 1e-9)===False);
      $this->CheckVal('AssertThrows passes'          , $Case->AssertThrows(Fn()=>Throw New \RuntimeException('x'), \RuntimeException::class)===False);

      C_Assert::Get()->SetContext($Old);
      $Case->Dispose();
    }

    Function TestThrows()
    {
      $Case=$this->Create_Object('/UnitTest/Case');
      $Ctx =$Case->Test_GetContext();
      $A   =$this->Create_Object('/UnitTest/Assert', ['Context'=>$Ctx]);

      $Ctx->SetFailed(False);
      $this->CheckVal('Throws default Throwable'      , $A->Throws(Fn()=>Throw New \Exception('x'))===False && !$Ctx->IsFailed);
      $this->CheckVal('Throws class message code'     , $A->Throws(Fn()=>Throw New \RuntimeException('boom', 7), \RuntimeException::class, 'boom', 7)===False);
      $this->CheckVal('Throws no exception fails'     , $this->Quiet(Fn()=>$A->Throws(Fn()=>Null, \RuntimeException::class))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('Throws wrong class fails'      , $this->Quiet(Fn()=>$A->Throws(Fn()=>Throw New \LogicException('x'), \RuntimeException::class))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('Throws wrong message fails'    , $this->Quiet(Fn()=>$A->Throws(Fn()=>Throw New \RuntimeException('boom', 7), \RuntimeException::class, 'other'))===True && $Ctx->IsFailed);
      $Ctx->SetFailed(False);
      $this->CheckVal('Throws wrong code fails'       , $this->Quiet(Fn()=>$A->Throws(Fn()=>Throw New \RuntimeException('boom', 7), \RuntimeException::class, 'boom', 8))===True && $Ctx->IsFailed);

      $A->Dispose();
      $Case->Dispose();
    }
  }
